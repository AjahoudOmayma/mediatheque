<?php

namespace App\Service;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\User;
use App\Enum\CopyStatus;
use App\Enum\MemberStatus;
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

    /** Nombre de prêts non rendus de l'adhérent. */
    public function countCurrentLoans(Member $member): int
    {
        return $this->em->getRepository(Loan::class)->count([
            'member' => $member,
            'returnedAt' => null,
        ]);
    }
}