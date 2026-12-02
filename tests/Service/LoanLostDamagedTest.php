<?php

namespace App\Tests\Service;

use App\Enum\CopyStatus;
use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use App\Exception\LoanRuleViolation;
use App\Service\LoanService;
use App\Service\ReservationService;
use App\Tests\DatabaseTestCase;
use App\Tests\Support\CreatesDomainData;

class LoanLostDamagedTest extends DatabaseTestCase
{
    use CreatesDomainData;

    private LoanService $loans;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loans = new LoanService($this->em, new ReservationService($this->em));
        $this->now = new \DateTimeImmutable('2026-12-01 10:00:00');
    }

    public function testDeclaringLostClosesLoanAndPenalisesMember(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember(null, $site);
        $copy = $this->makeCopy($site);
        $loan = $this->loans->borrow($member, $copy, null, $this->now);

        $penalty = $this->loans->declareLostOrDamaged($loan, PenaltyReason::Lost, $this->now->modify('+3 days'));

        self::assertSame(CopyStatus::Lost, $copy->getStatus());
        self::assertNotNull($loan->getReturnedAt());
        self::assertSame(PenaltyReason::Lost, $penalty->getReason());
        self::assertSame(PenaltyStatus::Due, $penalty->getStatus());
        self::assertSame($copy, $penalty->getCopy());
        self::assertSame($loan, $penalty->getLoan());
        self::assertSame($member, $penalty->getMember());
    }

    public function testDeclaringDamagedSetsCopyStatus(): void
    {
        $site = $this->makeSite();
        $loan = $this->loans->borrow($this->makeMember(null, $site), $this->makeCopy($site), null, $this->now);

        $this->loans->declareLostOrDamaged($loan, PenaltyReason::Damaged, $this->now);

        self::assertSame(CopyStatus::Damaged, $loan->getCopy()->getStatus());
    }

    public function testCannotDeclareLostAnAlreadyReturnedLoan(): void
    {
        $site = $this->makeSite();
        $copy = $this->makeCopy($site);
        $loan = $this->loans->borrow($this->makeMember(null, $site), $copy, null, $this->now);
        $this->loans->returnLoan($loan, $site, $this->now->modify('+2 days'));

        $this->expectException(LoanRuleViolation::class);
        $this->loans->declareLostOrDamaged($loan, PenaltyReason::Lost, $this->now->modify('+3 days'));
    }

    public function testDeclaringLostFreesTheMemberLoanQuota(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember($this->makePlan(maxLoans: 1), $site);
        $first = $this->loans->borrow($member, $this->makeCopy($site), null, $this->now);

        $this->loans->declareLostOrDamaged($first, PenaltyReason::Lost, $this->now->modify('+1 day'));

        $second = $this->loans->borrow($member, $this->makeCopy($site), null, $this->now->modify('+2 days'));
        self::assertNotNull($second->getId());
    }
}