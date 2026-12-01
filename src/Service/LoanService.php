<?php

namespace App\Service;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Penalty;
use App\Entity\Site;
use App\Entity\User;
use App\Enum\CopyStatus;
use App\Enum\MemberStatus;
use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use App\Exception\LoanRuleViolation;
use Doctrine\ORM\EntityManagerInterface;

class LoanService
{
    public function __construct(private EntityManagerInterface $em)
    {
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

        if ($copy->getStatus() !== CopyStatus::Available) {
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

        $this->em->persist($loan);
        $this->em->flush();

        return $loan;
    }

    /**
     * Enregistre le retour d'un exemplaire sur un site, avec pénalité si le retour est tardif.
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

        return $loan;
    }

    /** Nombre de prêts non rendus de l'adhérent. */
    public function countCurrentLoans(Member $member): int
    {
        return $this->em->getRepository(Loan::class)->count([
            'member' => $member,
            'returnedAt' => null,
        ]);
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