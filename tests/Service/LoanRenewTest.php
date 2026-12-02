<?php

namespace App\Tests\Service;

use App\Enum\CopyStatus;
use App\Enum\ReservationStatus;
use App\Exception\LoanRuleViolation;
use App\Service\LoanService;
use App\Service\ReservationService;
use App\Tests\DatabaseTestCase;
use App\Tests\Support\CreatesDomainData;

class LoanRenewTest extends DatabaseTestCase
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

    public function testRenewExtendsDueDateByPlanLoanDays(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember($this->makePlan(loanDays: 14), $site);
        $loan = $this->loans->borrow($member, $this->makeCopy($site), null, $this->now);
        $originalDue = $loan->getDueAt();

        $this->loans->renew($loan, $this->now->modify('+5 days'));

        self::assertSame(1, $loan->getRenewals());
        self::assertSame(
            $originalDue->modify('+14 days')->format('Y-m-d'),
            $loan->getDueAt()->format('Y-m-d')
        );
    }

    public function testCannotRenewTwice(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember(null, $site);
        $loan = $this->loans->borrow($member, $this->makeCopy($site), null, $this->now);
        $this->loans->renew($loan, $this->now);

        $this->expectException(LoanRuleViolation::class);
        $this->loans->renew($loan, $this->now->modify('+1 day'));
    }

    public function testCannotRenewAReturnedLoan(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember(null, $site);
        $copy = $this->makeCopy($site);
        $loan = $this->loans->borrow($member, $copy, null, $this->now);
        $this->loans->returnLoan($loan, $site, $this->now->modify('+3 days'));

        $this->expectException(LoanRuleViolation::class);
        $this->loans->renew($loan, $this->now->modify('+4 days'));
    }

    public function testRenewIsRefusedWhenSomeoneIsWaiting(): void
    {
        $site = $this->makeSite();
        $edition = $this->makeEdition();
        $copy = $this->makeCopy($site, $edition);
        $borrower = $this->makeMember(null, $site);
        $waiter = $this->makeMember(null, $site);

        $loan = $this->loans->borrow($borrower, $copy, null, $this->now);
        $this->reservations->reserve($waiter, $edition, $site, $this->now->modify('+1 hour'));

        $this->expectException(LoanRuleViolation::class);
        $this->loans->renew($loan, $this->now->modify('+2 days'));
    }

    public function testRenewIsAllowedWhenQueueIsEmpty(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember(null, $site);
        $loan = $this->loans->borrow($member, $this->makeCopy($site), null, $this->now);

        $this->loans->renew($loan, $this->now->modify('+1 day'));

        self::assertSame(1, $loan->getRenewals());
    }
}