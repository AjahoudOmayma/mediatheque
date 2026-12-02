<?php

namespace App\Tests\Service;

use App\Entity\Copy;
use App\Entity\Transfer;
use App\Enum\CopyStatus;
use App\Enum\MemberStatus;
use App\Enum\ReservationStatus;
use App\Enum\TransferStatus;
use App\Exception\LoanRuleViolation;
use App\Exception\ReservationRuleViolation;
use App\Service\LoanService;
use App\Service\ReservationService;
use App\Tests\DatabaseTestCase;
use App\Tests\Support\CreatesDomainData;

class ReservationServiceTest extends DatabaseTestCase
{
    use CreatesDomainData;

    private ReservationService $reservations;
    private LoanService $loans;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reservations = new ReservationService($this->em);
        $this->loans = new LoanService($this->em, $this->reservations);
        $this->now = new \DateTimeImmutable('2026-12-01 10:00:00');
    }

    /** @return Transfer[] */
    private function transfersOf(Copy $copy): array
    {
        return $this->em->getRepository(Transfer::class)->findBy(['copy' => $copy]);
    }

    /**
     * Une édition à un seul exemplaire, rendu (à J+3) par son emprunteur alors que deux adhérents
     * attendaient : le premier reçoit l'exemplaire mis de côté, le second reste en file.
     *
     * @return array{0: mixed, 1: mixed, 2: Copy, 3: mixed, 4: mixed, 5: mixed, 6: mixed}
     *         [site, édition, exemplaire, premier, second, réservation du premier, réservation du second]
     */
    private function heldCopyScenario(): array
    {
        $site = $this->makeSite();
        $edition = $this->makeEdition();
        $copy = $this->makeCopy($site, $edition);
        $borrower = $this->makeMember(null, $site);
        $first = $this->makeMember(null, $site);
        $second = $this->makeMember(null, $site);

        $loan = $this->loans->borrow($borrower, $copy, null, $this->now);
        $resFirst = $this->reservations->reserve($first, $edition, $site, $this->now->modify('+1 hour'));
        $resSecond = $this->reservations->reserve($second, $edition, $site, $this->now->modify('+2 hours'));
        $this->loans->returnLoan($loan, $site, $this->now->modify('+3 days'));

        return [$site, $edition, $copy, $first, $second, $resFirst, $resSecond];
    }

    public function testReservingACopyAvailableAtThePickupSiteHoldsItImmediately(): void
    {
        $site = $this->makeSite();
        $edition = $this->makeEdition();
        $copy = $this->makeCopy($site, $edition);
        $member = $this->makeMember(null, $site);

        $reservation = $this->reservations->reserve($member, $edition, $site, $this->now);

        self::assertSame(ReservationStatus::Ready, $reservation->getStatus());
        self::assertSame($copy, $reservation->getAssignedCopy());
        self::assertSame(CopyStatus::OnHold, $copy->getStatus());
        self::assertSame('2026-12-06', $reservation->getReadyUntil()->format('Y-m-d'));
        self::assertSame([], $this->transfersOf($copy));
    }

    public function testReservingACopyAvailableOnlyOnTheOtherSiteCreatesATransfer(): void
    {
        $siteA = $this->makeSite('Site A');
        $siteB = $this->makeSite('Site B');
        $edition = $this->makeEdition();
        $copy = $this->makeCopy($siteA, $edition);
        $member = $this->makeMember(null, $siteB);

        $reservation = $this->reservations->reserve($member, $edition, $siteB, $this->now);

        self::assertSame(ReservationStatus::Waiting, $reservation->getStatus());
        self::assertSame($copy, $reservation->getAssignedCopy());
        self::assertSame(CopyStatus::InTransit, $copy->getStatus());

        $transfers = $this->transfersOf($copy);
        self::assertCount(1, $transfers);
        self::assertSame($siteA, $transfers[0]->getFromSite());
        self::assertSame($siteB, $transfers[0]->getToSite());
        self::assertSame(TransferStatus::InTransit, $transfers[0]->getStatus());
        self::assertSame($reservation, $transfers[0]->getReservation());
    }

    public function testReceivingTheTransferMakesTheReservationReady(): void
    {
        $siteA = $this->makeSite('Site A');
        $siteB = $this->makeSite('Site B');
        $edition = $this->makeEdition();
        $copy = $this->makeCopy($siteA, $edition);
        $member = $this->makeMember(null, $siteB);
        $reservation = $this->reservations->reserve($member, $edition, $siteB, $this->now);

        $this->reservations->receiveTransfer($this->transfersOf($copy)[0], $this->now->modify('+2 days'));

        self::assertSame(TransferStatus::Received, $this->transfersOf($copy)[0]->getStatus());
        self::assertSame($siteB, $copy->getSite());
        self::assertSame(CopyStatus::OnHold, $copy->getStatus());
        self::assertSame(ReservationStatus::Ready, $reservation->getStatus());
        self::assertSame('2026-12-08', $reservation->getReadyUntil()->format('Y-m-d'));
    }

    public function testCannotReceiveTheSameTransferTwice(): void
    {
        $siteA = $this->makeSite('Site A');
        $siteB = $this->makeSite('Site B');
        $edition = $this->makeEdition();
        $copy = $this->makeCopy($siteA, $edition);
        $this->reservations->reserve($this->makeMember(null, $siteB), $edition, $siteB, $this->now);
        $transfer = $this->transfersOf($copy)[0];
        $this->reservations->receiveTransfer($transfer, $this->now->modify('+2 days'));

        $this->expectException(ReservationRuleViolation::class);
        $this->reservations->receiveTransfer($transfer, $this->now->modify('+3 days'));
    }

    public function testReservationWaitsWhenNoCopyIsAvailable(): void
    {
        $site = $this->makeSite();
        $edition = $this->makeEdition();
        $this->makeCopy($site, $edition, CopyStatus::OnLoan);
        $member = $this->makeMember(null, $site);

        $reservation = $this->reservations->reserve($member, $edition, $site, $this->now);

        self::assertSame(ReservationStatus::Waiting, $reservation->getStatus());
        self::assertNull($reservation->getAssignedCopy());
    }

    public function testReturnedCopyIsHeldForTheFirstMemberInTheQueue(): void
    {
        [, , $copy, , , $resFirst, $resSecond] = $this->heldCopyScenario();

        self::assertSame(ReservationStatus::Ready, $resFirst->getStatus());
        self::assertSame($copy, $resFirst->getAssignedCopy());
        self::assertSame('2026-12-09', $resFirst->getReadyUntil()->format('Y-m-d'));
        self::assertSame(CopyStatus::OnHold, $copy->getStatus());
        self::assertSame(ReservationStatus::Waiting, $resSecond->getStatus());
        self::assertNull($resSecond->getAssignedCopy());
    }

    public function testReturnOnAnotherSiteTriggersATransferToThePickupSite(): void
    {
        $siteA = $this->makeSite('Site A');
        $siteB = $this->makeSite('Site B');
        $edition = $this->makeEdition();
        $copy = $this->makeCopy($siteA, $edition);
        $borrower = $this->makeMember(null, $siteA);
        $reserver = $this->makeMember(null, $siteB);

        $loan = $this->loans->borrow($borrower, $copy, null, $this->now);
        $reservation = $this->reservations->reserve($reserver, $edition, $siteB, $this->now->modify('+1 hour'));
        self::assertNull($reservation->getAssignedCopy());

        $this->loans->returnLoan($loan, $siteA, $this->now->modify('+2 days'));

        self::assertSame($copy, $reservation->getAssignedCopy());
        self::assertSame(CopyStatus::InTransit, $copy->getStatus());
        self::assertSame(ReservationStatus::Waiting, $reservation->getStatus());
        $transfers = $this->transfersOf($copy);
        self::assertCount(1, $transfers);
        self::assertSame($siteB, $transfers[0]->getToSite());
    }

    public function testOnlyTheReservingMemberCanBorrowTheHeldCopy(): void
    {
        [, , $copy, $first, $second, $resFirst] = $this->heldCopyScenario();
        $day = $this->now->modify('+4 days');

        try {
            $this->loans->borrow($second, $copy, null, $day);
            self::fail('Un autre adhérent ne doit pas pouvoir emprunter l\'exemplaire mis de côté.');
        } catch (LoanRuleViolation) {
            self::assertSame(CopyStatus::OnHold, $copy->getStatus());
        }

        $loan = $this->loans->borrow($first, $copy, null, $day);

        self::assertNotNull($loan->getId());
        self::assertSame(CopyStatus::OnLoan, $copy->getStatus());
        self::assertSame(ReservationStatus::Fulfilled, $resFirst->getStatus());
    }

    public function testHeldCopyCannotBeBorrowedAfterTheHoldExpired(): void
    {
        [, , $copy, $first] = $this->heldCopyScenario();

        $this->expectException(LoanRuleViolation::class);
        $this->loans->borrow($first, $copy, null, $this->now->modify('+10 days'));
    }

    public function testCannotReserveTheSameEditionTwice(): void
    {
        $site = $this->makeSite();
        $edition = $this->makeEdition();
        $this->makeCopy($site, $edition, CopyStatus::OnLoan);
        $member = $this->makeMember(null, $site);
        $this->reservations->reserve($member, $edition, $site, $this->now);

        $this->expectException(ReservationRuleViolation::class);
        $this->reservations->reserve($member, $edition, $site, $this->now->modify('+1 hour'));
    }

    public function testReservationLimitOfThePlanIsEnforced(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember($this->makePlan(maxReservations: 1), $site);
        $editionOne = $this->makeEdition();
        $editionTwo = $this->makeEdition();
        $this->makeCopy($site, $editionOne, CopyStatus::OnLoan);
        $this->makeCopy($site, $editionTwo, CopyStatus::OnLoan);

        $this->reservations->reserve($member, $editionOne, $site, $this->now);

        $this->expectException(ReservationRuleViolation::class);
        $this->reservations->reserve($member, $editionTwo, $site, $this->now->modify('+1 hour'));
    }

    public function testSuspendedMemberCannotReserve(): void
    {
        $site = $this->makeSite();
        $edition = $this->makeEdition();
        $this->makeCopy($site, $edition);
        $member = $this->makeMember(null, $site, MemberStatus::Suspended);

        $this->expectException(ReservationRuleViolation::class);
        $this->reservations->reserve($member, $edition, $site, $this->now);
    }

    public function testCancellingAReadyReservationServesTheNextInQueue(): void
    {
        [, , $copy, , , $resFirst, $resSecond] = $this->heldCopyScenario();

        $this->reservations->cancel($resFirst, $this->now->modify('+4 days'));

        self::assertSame(ReservationStatus::Cancelled, $resFirst->getStatus());
        self::assertSame(ReservationStatus::Ready, $resSecond->getStatus());
        self::assertSame($copy, $resSecond->getAssignedCopy());
        self::assertSame(CopyStatus::OnHold, $copy->getStatus());
    }

    public function testCancellingAWaitingReservationWithoutCopy(): void
    {
        $site = $this->makeSite();
        $edition = $this->makeEdition();
        $this->makeCopy($site, $edition, CopyStatus::OnLoan);
        $reservation = $this->reservations->reserve($this->makeMember(null, $site), $edition, $site, $this->now);

        $this->reservations->cancel($reservation, $this->now->modify('+1 day'));

        self::assertSame(ReservationStatus::Cancelled, $reservation->getStatus());
    }

    public function testCannotCancelAReservationTwice(): void
    {
        $site = $this->makeSite();
        $edition = $this->makeEdition();
        $this->makeCopy($site, $edition, CopyStatus::OnLoan);
        $reservation = $this->reservations->reserve($this->makeMember(null, $site), $edition, $site, $this->now);
        $this->reservations->cancel($reservation, $this->now->modify('+1 day'));

        $this->expectException(ReservationRuleViolation::class);
        $this->reservations->cancel($reservation, $this->now->modify('+2 days'));
    }

    public function testCopyBecomesAvailableWhenReservationIsCancelledDuringTransit(): void
    {
        $siteA = $this->makeSite('Site A');
        $siteB = $this->makeSite('Site B');
        $edition = $this->makeEdition();
        $copy = $this->makeCopy($siteA, $edition);
        $reservation = $this->reservations->reserve($this->makeMember(null, $siteB), $edition, $siteB, $this->now);

        $this->reservations->cancel($reservation, $this->now->modify('+1 day'));
        self::assertSame(CopyStatus::InTransit, $copy->getStatus());

        $this->reservations->receiveTransfer($this->transfersOf($copy)[0], $this->now->modify('+2 days'));

        self::assertSame(CopyStatus::Available, $copy->getStatus());
        self::assertSame($siteB, $copy->getSite());
    }

    public function testOverdueReadyReservationExpiresAndTheNextIsServed(): void
    {
        [, , $copy, , , $resFirst, $resSecond] = $this->heldCopyScenario();

        $expired = $this->reservations->expireOverdue($this->now->modify('+9 days'));

        self::assertSame(1, $expired);
        self::assertSame(ReservationStatus::Expired, $resFirst->getStatus());
        self::assertSame(ReservationStatus::Ready, $resSecond->getStatus());
        self::assertSame($copy, $resSecond->getAssignedCopy());
        self::assertSame('2026-12-15', $resSecond->getReadyUntil()->format('Y-m-d'));
    }

    public function testReadyReservationWithinItsDeadlineIsNotExpired(): void
    {
        [, , , , , $resFirst] = $this->heldCopyScenario();

        $expired = $this->reservations->expireOverdue($this->now->modify('+7 days'));

        self::assertSame(0, $expired);
        self::assertSame(ReservationStatus::Ready, $resFirst->getStatus());
    }
}
