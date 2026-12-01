<?php

namespace App\DataFixtures;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Penalty;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfer;
use App\Entity\User;
use App\Enum\CopyStatus;
use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use App\Enum\ReservationStatus;
use App\Enum\TransferStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Faker\Generator;

class CirculationFixtures extends Fixture implements DependentFixtureInterface
{
    // Les adhérents 1 à 4 sont expirés et 5 à 6 suspendus (voir BaseFixtures)
    private const FIRST_ACTIVE = 7;

    private ObjectManager $manager;
    private Generator $faker;
    private \DateTimeImmutable $now;
    /** @var array<string, Site> */
    private array $sites = [];
    /** @var Copy[] */
    private array $availableCopies = [];
    private array $used = [];
    private array $loanCount = [];
    private array $reservationCount = [];

    public function getDependencies(): array
    {
        return [BaseFixtures::class, CatalogueFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $this->manager = $manager;
        $this->faker = Factory::create('fr_FR');
        $this->faker->seed(44);
        $this->now = new \DateTimeImmutable('now');
        $this->sites = [
            'centre' => $this->getReference('site_centre', Site::class),
            'nord' => $this->getReference('site_nord', Site::class),
        ];
        $this->availableCopies = $manager->getRepository(Copy::class)
            ->findBy(['status' => CopyStatus::Available]);

        $this->hotEditions();        // éditions toutes empruntées + file d'attente
        $this->transferInTransit();  // un exemplaire en cours de transfert
        $this->readyReservations();  // réservations prêtes à être retirées
        $this->historicTransfers();  // transferts passés, réservations honorées
        $this->currentLoans();       // prêts en cours, dont des retards
        $this->pastLoans(150);       // historique de prêts rendus, dont des retards pénalisés
        $this->lostAndDamaged();     // pénalités pour exemplaires perdus ou abîmés
        $this->otherReservations();  // réservations expirées ou annulées

        $manager->flush();
    }

    /** Scénario : toutes les copies d'une édition sont empruntées, des adhérents attendent. */
    private function hotEditions(): void
    {
        $byEdition = $this->groupFree();
        $ids = array_keys(array_filter($byEdition, fn (array $c) => count($c) >= 2 && count($c) <= 3));
        $ids = array_values($this->faker->randomElements($ids, min(6, count($ids)), false));

        foreach ($ids as $n => $editionId) {
            $borrowers = [];
            foreach ($byEdition[$editionId] as $copy) {
                $i = $this->pickMember('loan', $borrowers);
                $borrowers[] = $i;
                $loanedAt = $this->now->modify('-' . $this->faker->numberBetween(1, 10) . ' days');
                $this->makeLoan($this->member($i), $copy, $loanedAt, null);
                $copy->setStatus(CopyStatus::OnLoan);
                $this->used[spl_object_id($copy)] = true;
            }

            $edition = $byEdition[$editionId][0]->getEdition();
            $waiting = $n < 4 ? 2 : 1;
            $excluded = $borrowers;
            for ($k = 0; $k < $waiting; $k++) {
                $i = $this->pickMember('reservation', $excluded);
                $excluded[] = $i;
                $member = $this->member($i);
                $this->makeReservation(
                    $member,
                    $edition,
                    $this->pickupFor($member),
                    ReservationStatus::Waiting,
                    $this->now->modify('-' . ($waiting - $k + 1) . ' days')
                );
            }
        }
    }

    /** Scénario : l'unique exemplaire disponible voyage vers le site de retrait. */
    private function transferInTransit(): void
    {
        $byEdition = $this->groupFree();
        $ids = array_keys(array_filter($byEdition, fn (array $c) => count($c) === 1));
        if ($ids === []) {
            return;
        }
        $copy = $byEdition[$this->faker->randomElement($ids)][0];
        $from = $copy->getSite();
        $to = $this->otherSite($from);
        $member = $this->member($this->pickMember('reservation'));

        // Choix de conception : la réservation reste « waiting » tant que l'exemplaire n'est pas arrivé
        $reservation = $this->makeReservation(
            $member, $copy->getEdition(), $to, ReservationStatus::Waiting,
            $this->now->modify('-3 days'), $copy
        );
        $copy->setStatus(CopyStatus::InTransit);
        $this->used[spl_object_id($copy)] = true;
        $this->makeTransfer($copy, $from, $to, $reservation, TransferStatus::InTransit, $this->now->modify('-2 days'), null);
    }

    /** Scénario : exemplaire mis de côté, l'adhérent a quelques jours pour le retirer. */
    private function readyReservations(): void
    {
        $byEdition = $this->groupFree();
        $ids = array_keys(array_filter($byEdition, fn (array $c) => count($c) >= 2));
        $ids = array_values($this->faker->randomElements($ids, min(2, count($ids)), false));

        foreach ($ids as $n => $editionId) {
            $copy = $byEdition[$editionId][0];
            $member = $this->member($this->pickMember('reservation'));
            $copy->setStatus(CopyStatus::OnHold);
            $this->used[spl_object_id($copy)] = true;
            $this->makeReservation(
                $member, $copy->getEdition(), $copy->getSite(), ReservationStatus::Ready,
                $this->now->modify('-8 days'), $copy, $this->now->modify('+' . (2 + 2 * $n) . ' days')
            );
        }
    }

    /** Historique : transfert reçu, réservation honorée, prêt rendu. */
    private function historicTransfers(): void
    {
        for ($k = 0; $k < 2; $k++) {
            $copy = $this->faker->randomElement($this->freeCopies());
            $this->used[spl_object_id($copy)] = true;
            $from = $copy->getSite();
            $to = $this->otherSite($from);
            $member = $this->member($this->faker->numberBetween(self::FIRST_ACTIVE, BaseFixtures::MEMBER_COUNT));

            $reservation = $this->makeReservation(
                $member, $copy->getEdition(), $to, ReservationStatus::Fulfilled,
                $this->now->modify('-72 days'), $copy
            );
            $this->makeTransfer(
                $copy, $from, $to, $reservation, TransferStatus::Received,
                $this->now->modify('-70 days'), $this->now->modify('-68 days')
            );
            $copy->setSite($to);
            $this->makeLoan($member, $copy, $this->now->modify('-67 days'), $this->now->modify('-57 days'));
        }
    }

    /** 30 prêts normaux et 8 prêts en retard, dans la limite de chaque formule. */
    private function currentLoans(): void
    {
        for ($k = 0; $k < 38; $k++) {
            $copy = $this->faker->randomElement($this->freeCopies());
            $member = $this->member($this->pickMember('loan'));
            $plan = $member->getPlan();
            $overdue = $k >= 30;
            $renewals = (!$overdue && $plan->getMaxRenewals() > 0 && $this->faker->boolean(20)) ? 1 : 0;
            $days = $overdue
                ? $plan->getLoanDays() + $this->faker->numberBetween(3, 12)
                : $this->faker->numberBetween(1, max(1, $plan->getLoanDays() - 3));

            $this->makeLoan($member, $copy, $this->now->modify("-{$days} days"), null, $renewals);
            $copy->setStatus(CopyStatus::OnLoan);
            $this->used[spl_object_id($copy)] = true;
        }
    }

    /** Prêts rendus (sans chevauchement sur un même exemplaire), 20 % avec retard et pénalité. */
    private function pastLoans(int $count): void
    {
        $pool = $this->freeCopies();
        $slots = [];
        $created = 0;
        $attempts = 0;

        while ($created < $count && $attempts++ < $count * 30) {
            $copy = $this->faker->randomElement($pool);
            $member = $this->member($this->faker->numberBetween(self::FIRST_ACTIVE, BaseFixtures::MEMBER_COUNT));
            $plan = $member->getPlan();
            $renewals = ($plan->getMaxRenewals() > 0 && $this->faker->boolean(25)) ? 1 : 0;
            $total = $plan->getLoanDays() + $renewals * $plan->getRenewalDays();

            $loanedAt = $this->now->modify('-' . $this->faker->numberBetween(100, 220) . ' days');
            $due = $loanedAt->modify("+{$total} days");
            $late = $this->faker->boolean(20);
            $lateDays = $late ? $this->faker->numberBetween(1, 15) : 0;
            $returnedAt = $late
                ? $due->modify("+{$lateDays} days")
                : $loanedAt->modify('+' . $this->faker->numberBetween(3, $total) . ' days');

            $key = spl_object_id($copy);
            foreach ($slots[$key] ?? [] as [$start, $end]) {
                if ($loanedAt < $end && $returnedAt > $start) {
                    continue 2;
                }
            }
            $slots[$key][] = [$loanedAt, $returnedAt];

            $loan = $this->makeLoan($member, $copy, $loanedAt, $returnedAt, $renewals);
            $created++;

            if ($late) {
                $paid = $this->faker->boolean(75);
                $penalty = (new Penalty())
                    ->setMember($member)
                    ->setLoan($loan)
                    ->setAmount(number_format($lateDays * (float) $plan->getFinePerDay(), 2, '.', ''))
                    ->setReason(PenaltyReason::Late)
                    ->setStatus($paid ? PenaltyStatus::Paid : PenaltyStatus::Due)
                    ->setCreatedAt($returnedAt)
                    ->setPaidAt($paid ? $returnedAt->modify('+2 days') : null);
                $this->manager->persist($penalty);
            }
        }
    }

    private function lostAndDamaged(): void
    {
        $repo = $this->manager->getRepository(Copy::class);

        foreach ($repo->findBy(['status' => CopyStatus::Lost]) as $copy) {
            $createdAt = $this->now->modify('-' . $this->faker->numberBetween(5, 60) . ' days');
            $penalty = (new Penalty())
                ->setMember($this->member($this->faker->numberBetween(self::FIRST_ACTIVE, BaseFixtures::MEMBER_COUNT)))
                ->setCopy($copy)
                ->setAmount('25.00')
                ->setReason(PenaltyReason::Lost)
                ->setStatus(PenaltyStatus::Due)
                ->setCreatedAt($createdAt);
            $this->manager->persist($penalty);
        }

        foreach ($repo->findBy(['status' => CopyStatus::Damaged]) as $copy) {
            $createdAt = $this->now->modify('-' . $this->faker->numberBetween(5, 60) . ' days');
            $penalty = (new Penalty())
                ->setMember($this->member($this->faker->numberBetween(self::FIRST_ACTIVE, BaseFixtures::MEMBER_COUNT)))
                ->setCopy($copy)
                ->setAmount('8.00')
                ->setReason(PenaltyReason::Damaged)
                ->setStatus(PenaltyStatus::Paid)
                ->setCreatedAt($createdAt)
                ->setPaidAt($createdAt->modify('+1 day'));
            $this->manager->persist($penalty);
        }
    }

    private function otherReservations(): void
    {
        $editions = $this->manager->getRepository(Edition::class)->findAll();

        for ($k = 0; $k < 6; $k++) {
            $expired = $k < 3;
            $createdAt = $this->now->modify('-' . $this->faker->numberBetween(30, 90) . ' days');
            $this->makeReservation(
                $this->member($this->faker->numberBetween(self::FIRST_ACTIVE, BaseFixtures::MEMBER_COUNT)),
                $this->faker->randomElement($editions),
                $this->faker->randomElement(array_values($this->sites)),
                $expired ? ReservationStatus::Expired : ReservationStatus::Cancelled,
                $createdAt,
                null,
                $expired ? $createdAt->modify('+10 days') : null
            );
        }
    }

    // ---------------------------------------------------------------- outils

    private function member(int $i): Member
    {
        return $this->getReference('member_' . $i, Member::class);
    }

    /** Choisit un adhérent actif qui n'a pas atteint la limite de sa formule. */
    private function pickMember(string $kind, array $exclude = []): int
    {
        for ($try = 0; $try < 300; $try++) {
            $i = $this->faker->numberBetween(self::FIRST_ACTIVE, BaseFixtures::MEMBER_COUNT);
            if (in_array($i, $exclude, true)) {
                continue;
            }
            $plan = $this->member($i)->getPlan();
            if ($kind === 'loan') {
                $used = $this->loanCount[$i] ?? 0;
                $limit = $plan->getMaxLoans();
            } else {
                $used = $this->reservationCount[$i] ?? 0;
                $limit = $plan->getMaxReservations();
            }
            if ($used < $limit) {
                if ($kind === 'loan') {
                    $this->loanCount[$i] = $used + 1;
                } else {
                    $this->reservationCount[$i] = $used + 1;
                }

                return $i;
            }
        }
        throw new \RuntimeException('Aucun adhérent disponible pour le scénario.');
    }

    /** @return Copy[] */
    private function freeCopies(): array
    {
        return array_values(array_filter(
            $this->availableCopies,
            fn (Copy $c) => !isset($this->used[spl_object_id($c)])
        ));
    }

    /** @return array<int, Copy[]> copies libres groupées par id d'édition */
    private function groupFree(): array
    {
        $grouped = [];
        foreach ($this->freeCopies() as $copy) {
            $grouped[$copy->getEdition()->getId()][] = $copy;
        }

        return $grouped;
    }

    private function otherSite(Site $site): Site
    {
        return $site->getId() === $this->sites['centre']->getId() ? $this->sites['nord'] : $this->sites['centre'];
    }

    private function pickupFor(Member $member): Site
    {
        return $this->faker->boolean(70) ? $member->getHomeSite() : $this->otherSite($member->getHomeSite());
    }

    private function librarianFor(Site $site): User
    {
        $key = $site->getId() === $this->sites['centre']->getId() ? 'centre' : 'nord';

        return $this->getReference('librarian_' . $key, User::class);
    }

    private function makeLoan(Member $member, Copy $copy, \DateTimeImmutable $loanedAt, ?\DateTimeImmutable $returnedAt, int $renewals = 0): Loan
    {
        $plan = $member->getPlan();
        $days = $plan->getLoanDays() + $renewals * $plan->getRenewalDays();

        $loan = (new Loan())
            ->setMember($member)
            ->setCopy($copy)
            ->setLoanedAt($loanedAt)
            ->setDueAt($loanedAt->modify("+{$days} days"))
            ->setReturnedAt($returnedAt)
            ->setRenewals($renewals)
            ->setLoanSite($copy->getSite())
            ->setReturnSite($returnedAt ? $copy->getSite() : null)
            ->setProcessedBy($this->librarianFor($copy->getSite()));
        $this->manager->persist($loan);

        return $loan;
    }

    private function makeReservation(
        Member $member,
        Edition $edition,
        Site $pickup,
        ReservationStatus $status,
        \DateTimeImmutable $createdAt,
        ?Copy $assigned = null,
        ?\DateTimeImmutable $readyUntil = null
    ): Reservation {
        $reservation = (new Reservation())
            ->setMember($member)
            ->setEdition($edition)
            ->setPickupSite($pickup)
            ->setStatus($status)
            ->setCreatedAt($createdAt)
            ->setAssignedCopy($assigned)
            ->setReadyUntil($readyUntil);
        $this->manager->persist($reservation);

        return $reservation;
    }

    private function makeTransfer(
        Copy $copy,
        Site $from,
        Site $to,
        ?Reservation $reservation,
        TransferStatus $status,
        \DateTimeImmutable $requestedAt,
        ?\DateTimeImmutable $receivedAt
    ): Transfer {
        $transfer = (new Transfer())
            ->setCopy($copy)
            ->setFromSite($from)
            ->setToSite($to)
            ->setReservation($reservation)
            ->setStatus($status)
            ->setRequestedAt($requestedAt)
            ->setReceivedAt($receivedAt);
        $this->manager->persist($transfer);

        return $transfer;
    }
}