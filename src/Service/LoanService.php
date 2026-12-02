<?php

namespace App\Service;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Penalty;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\User;
use App\Enum\CopyStatus;
use App\Enum\MemberStatus;
use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use App\Enum\ReservationStatus;
use App\Exception\LoanRuleViolation;
use Doctrine\ORM\EntityManagerInterface;

class LoanService
{
    private ReservationService $reservations;
    public const MAX_RENEWALS = 1;

    public function __construct(private EntityManagerInterface $em, ?ReservationService $reservations = null)
    {
        $this->reservations = $reservations ?? new ReservationService($em);
    }

    /**
     * Enregistre l'emprunt d'un exemplaire par un adhérent.
     *
     * @throws LoanRuleViolation si une règle n'est pas respectée
     */
    public function borrow(Member $member, Copy $copy, ?User $processedBy = null, ?\DateTimeImmutable $now = null): Loan
    {
        $now ??= new \DateTimeImmutable();
        $today = $now->setTime(0, 0);

        if ($member->getStatus() !== MemberStatus::Active) {
            throw new LoanRuleViolation('Cet adhérent n\'est pas actif : il ne peut pas emprunter.');
        }

        if ($member->getSubscriptionEnd() < $today) {
            throw new LoanRuleViolation('L\'abonnement de cet adhérent est terminé.');
        }

        $reservation = null;
        if ($copy->getStatus() === CopyStatus::OnHold) {
            $reservation = $this->findHoldFor($member, $copy, $now);
            if ($reservation === null) {
                throw new LoanRuleViolation('Cet exemplaire est mis de côté pour un autre adhérent.');
            }
        } elseif ($copy->getStatus() !== CopyStatus::Available) {
            throw new LoanRuleViolation('Cet exemplaire n\'est pas disponible.');
        }

        $plan = $member->getPlan();
        if ($this->countCurrentLoans($member) >= $plan->getMaxLoans()) {
            throw new LoanRuleViolation(sprintf(
                'Limite de %d prêts simultanés atteinte pour la formule « %s ».',
                $plan->getMaxLoans(),
                $plan->getName()
            ));
        }

        $loan = (new Loan())
            ->setMember($member)
            ->setCopy($copy)
            ->setLoanedAt($now)
            ->setDueAt($today->modify(sprintf('+%d days', $plan->getLoanDays())))
            ->setRenewals(0)
            ->setLoanSite($copy->getSite())
            ->setProcessedBy($processedBy);

        $copy->setStatus(CopyStatus::OnLoan);
        $reservation?->setStatus(ReservationStatus::Fulfilled);

        $this->em->persist($loan);
        $this->em->flush();

        return $loan;
    }

    /**
     * Enregistre le retour d'un exemplaire sur un site, avec pénalité si le retour est tardif,
     * puis sert la file d'attente des réservations de l'édition.
     *
     * @throws LoanRuleViolation si le prêt a déjà été rendu
     */
    public function returnLoan(Loan $loan, Site $returnSite, ?\DateTimeImmutable $now = null): Loan
    {
        $now ??= new \DateTimeImmutable();

        if ($loan->getReturnedAt() !== null) {
            throw new LoanRuleViolation('Ce prêt a déjà été rendu.');
        }

        $loan->setReturnedAt($now)->setReturnSite($returnSite);

        // L'exemplaire est physiquement sur le site où il a été rendu.
        $loan->getCopy()->setSite($returnSite)->setStatus(CopyStatus::Available);

        $this->applyLatePenalty($loan, $now);

        $this->em->flush();

        $this->reservations->serveQueue($loan->getCopy()->getEdition(), $now);

        return $loan;
    }

        /**
     * Déclare l'exemplaire d'un prêt perdu ou abîmé : le prêt est clôturé, l'exemplaire
     * passe dans l'état correspondant, une pénalité forfaitaire est créée.
     *
     * @throws LoanRuleViolation si le prêt est déjà rendu
     */
    public function declareLostOrDamaged(
        Loan $loan,
        PenaltyReason $reason,
        ?\DateTimeImmutable $now = null
    ): Penalty {
        if (!in_array($reason, [PenaltyReason::Lost, PenaltyReason::Damaged], true)) {
            throw new \InvalidArgumentException('Raison attendue : Lost ou Damaged.');
        }

        if ($loan->getReturnedAt() !== null) {
            throw new LoanRuleViolation('Ce prêt est déjà rendu.');
        }

        $now ??= new \DateTimeImmutable();
        $copy = $loan->getCopy();

        $loan->setReturnedAt($now);

        $copy->setStatus($reason === PenaltyReason::Lost ? CopyStatus::Lost : CopyStatus::Damaged);

        // Prix de remplacement forfaitaire (D31). L'entité Edition n'a pas de champ dédié.
        $amount = '25.00';

        $penalty = (new Penalty())
            ->setMember($loan->getMember())
            ->setLoan($loan)
            ->setCopy($copy)
            ->setAmount($amount)
            ->setReason($reason)
            ->setStatus(PenaltyStatus::Due)
            ->setCreatedAt($now);
        $this->em->persist($penalty);
        $this->em->flush();

        return $penalty;
    }
    

    /** Nombre de prêts non rendus de l'adhérent. */
    public function countCurrentLoans(Member $member): int
    {
        return $this->em->getRepository(Loan::class)->count([
            'member' => $member,
            'returnedAt' => null,
        ]);
    }

    /**
     * Prolonge un prêt en cours d'une durée égale à celle de la formule.
     *
     * @throws LoanRuleViolation si le prêt est rendu, déjà prolongé, ou si quelqu'un attend
     */
    public function renew(Loan $loan, ?\DateTimeImmutable $now = null): Loan
    {
        $now ??= new \DateTimeImmutable();

        if ($loan->getReturnedAt() !== null) {
            throw new LoanRuleViolation('Ce prêt est déjà rendu : il ne peut pas être prolongé.');
        }

        if ($loan->getRenewals() >= self::MAX_RENEWALS) {
            throw new LoanRuleViolation('Ce prêt a déjà été prolongé une fois.');
        }

        if ($this->reservations->hasWaitingFor($loan->getCopy()->getEdition())) {
            throw new LoanRuleViolation('Quelqu\'un attend ce document : la prolongation est refusée.');
        }

        $plan = $loan->getMember()->getPlan();
        $loan
            ->setRenewals($loan->getRenewals() + 1)
            ->setDueAt($loan->getDueAt()->modify(sprintf('+%d days', $plan->getLoanDays())));

        $this->em->flush();

        return $loan;
    }

    /** Réservation prête de l'adhérent pour cet exemplaire, si son délai de retrait n'est pas dépassé. */
    private function findHoldFor(Member $member, Copy $copy, \DateTimeImmutable $now): ?Reservation
    {
        $reservation = $this->em->getRepository(Reservation::class)->findOneBy([
            'member' => $member,
            'assignedCopy' => $copy,
            'status' => ReservationStatus::Ready,
        ]);

        if ($reservation !== null && $reservation->getReadyUntil() !== null && $reservation->getReadyUntil() < $now) {
            return null;
        }

        return $reservation;
    }

    private function applyLatePenalty(Loan $loan, \DateTimeImmutable $now): ?Penalty
    {
        $returnDay = $now->setTime(0, 0);
        $dueDay = $loan->getDueAt()->setTime(0, 0);

        // Un retour le jour de l'échéance n'est pas un retard.
        if ($returnDay <= $dueDay) {
            return null;
        }

        $lateDays = (int) $dueDay->diff($returnDay)->days;
        $member = $loan->getMember();
        $amount = number_format($lateDays * (float) $member->getPlan()->getFinePerDay(), 2, '.', '');

        $penalty = (new Penalty())
            ->setMember($member)
            ->setLoan($loan)
            ->setAmount($amount)
            ->setReason(PenaltyReason::Late)
            ->setStatus(PenaltyStatus::Due)
            ->setCreatedAt($now);
        $this->em->persist($penalty);

        return $penalty;
    }
}