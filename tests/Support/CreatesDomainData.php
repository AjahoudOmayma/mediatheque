<?php

namespace App\Tests\Support;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Member;
use App\Entity\Site;
use App\Entity\SubscriptionPlan;
use App\Entity\User;
use App\Entity\Work;
use App\Enum\CopyStatus;
use App\Enum\MemberStatus;

/** Fabrique des objets métier minimaux, uniques et persistés (requiert $this->em). */
trait CreatesDomainData
{
    private int $sequence = 0;

    protected function makeSite(string $name = 'Site de test'): Site
    {
        $site = (new Site())->setName($name);
        $this->em->persist($site);
        $this->em->flush();

        return $site;
    }

    protected function makePlan(
        int $maxLoans = 3,
        int $loanDays = 21,
        int $maxRenewals = 1,
        int $renewalDays = 14,
        int $maxReservations = 2,
        string $finePerDay = '0.50',
    ): SubscriptionPlan {
        $plan = (new SubscriptionPlan())
            ->setName('Formule ' . ++$this->sequence)
            ->setPrice('10.00')
            ->setMaxLoans($maxLoans)
            ->setLoanDays($loanDays)
            ->setMaxRenewals($maxRenewals)
            ->setRenewalDays($renewalDays)
            ->setMaxReservations($maxReservations)
            ->setFinePerDay($finePerDay);
        $this->em->persist($plan);
        $this->em->flush();

        return $plan;
    }

    protected function makeMember(
        ?SubscriptionPlan $plan = null,
        ?Site $site = null,
        MemberStatus $status = MemberStatus::Active,
        ?\DateTimeImmutable $subscriptionEnd = null,
    ): Member {
        $n = ++$this->sequence;
        $site ??= $this->makeSite();
        $plan ??= $this->makePlan();
        $subscriptionEnd ??= new \DateTimeImmutable('2027-12-31');

        $user = (new User())
            ->setEmail("adherent{$n}@test.local")
            ->setFirstName('Prénom')
            ->setLastName("Nom{$n}")
            ->setRoles(['ROLE_MEMBER'])
            ->setPassword('x');

        $member = (new Member())
            ->setUser($user)
            ->setPlan($plan)
            ->setHomeSite($site)
            ->setCardNumber("T-{$n}")
            ->setSubscriptionStart($subscriptionEnd->modify('-1 year'))
            ->setSubscriptionEnd($subscriptionEnd)
            ->setStatus($status);

        $this->em->persist($user);
        $this->em->persist($member);
        $this->em->flush();

        return $member;
    }

    protected function makeEdition(): Edition
    {
        $work = (new Work())->setTitle('Œuvre ' . ++$this->sequence);
        $edition = (new Edition())->setWork($work);
        $this->em->persist($work);
        $this->em->persist($edition);
        $this->em->flush();

        return $edition;
    }

    protected function makeCopy(
        ?Site $site = null,
        ?Edition $edition = null,
        CopyStatus $status = CopyStatus::Available,
    ): Copy {
        $copy = (new Copy())
            ->setSite($site ?? $this->makeSite())
            ->setEdition($edition ?? $this->makeEdition())
            ->setBarcode('TEST-' . ++$this->sequence)
            ->setStatus($status);
        $this->em->persist($copy);
        $this->em->flush();

        return $copy;
    }
}