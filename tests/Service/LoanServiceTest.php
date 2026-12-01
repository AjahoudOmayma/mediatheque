<?php

namespace App\Tests\Service;

use App\Entity\Loan;
use App\Enum\CopyStatus;
use App\Enum\MemberStatus;
use App\Exception\LoanRuleViolation;
use App\Service\LoanService;
use App\Tests\DatabaseTestCase;
use App\Tests\Support\CreatesDomainData;
use PHPUnit\Framework\Attributes\DataProvider;

class LoanServiceTest extends DatabaseTestCase
{
    use CreatesDomainData;

    private LoanService $service;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LoanService($this->em);
        $this->now = new \DateTimeImmutable('2026-12-01 10:00:00');
    }

    public function testBorrowCreatesLoanWithDueDateFromPlan(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember($this->makePlan(maxLoans: 3, loanDays: 14), $site);
        $copy = $this->makeCopy($site);

        $loan = $this->service->borrow($member, $copy, null, $this->now);

        self::assertSame('2026-12-15', $loan->getDueAt()->format('Y-m-d'));
        self::assertSame(CopyStatus::OnLoan, $copy->getStatus());
        self::assertNull($loan->getReturnedAt());
        self::assertSame(0, $loan->getRenewals());
        self::assertSame($site, $loan->getLoanSite());
    }

    public function testLoanDurationDependsOnThePlan(): void
    {
        $site = $this->makeSite();
        $short = $this->makeMember($this->makePlan(loanDays: 14), $site);
        $long = $this->makeMember($this->makePlan(loanDays: 28), $site);

        $loanShort = $this->service->borrow($short, $this->makeCopy($site), null, $this->now);
        $loanLong = $this->service->borrow($long, $this->makeCopy($site), null, $this->now);

        self::assertSame('2026-12-15', $loanShort->getDueAt()->format('Y-m-d'));
        self::assertSame('2026-12-29', $loanLong->getDueAt()->format('Y-m-d'));
    }

    public function testCannotExceedLoanLimitOfThePlan(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember($this->makePlan(maxLoans: 2), $site);
        $this->service->borrow($member, $this->makeCopy($site), null, $this->now);
        $this->service->borrow($member, $this->makeCopy($site), null, $this->now);
        $third = $this->makeCopy($site);

        try {
            $this->service->borrow($member, $third, null, $this->now);
            self::fail('Un troisième prêt aurait dû être refusé.');
        } catch (LoanRuleViolation) {
            self::assertSame(CopyStatus::Available, $third->getStatus());
            self::assertSame(2, $this->em->getRepository(Loan::class)->count(['member' => $member]));
        }
    }

    public function testReturnedLoansDoNotCountTowardTheLimit(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember($this->makePlan(maxLoans: 1), $site);

        $old = (new Loan())
            ->setMember($member)
            ->setCopy($this->makeCopy($site))
            ->setLoanedAt($this->now->modify('-30 days'))
            ->setDueAt($this->now->modify('-9 days'))
            ->setReturnedAt($this->now->modify('-10 days'))
            ->setLoanSite($site);
        $this->em->persist($old);
        $this->em->flush();

        $loan = $this->service->borrow($member, $this->makeCopy($site), null, $this->now);

        self::assertNotNull($loan->getId());
    }

    public static function unavailableStatuses(): iterable
    {
        foreach ([CopyStatus::OnLoan, CopyStatus::OnHold, CopyStatus::InTransit, CopyStatus::Lost, CopyStatus::Damaged] as $status) {
            yield $status->value => [$status];
        }
    }

    #[DataProvider('unavailableStatuses')]
    public function testCannotBorrowACopyThatIsNotAvailable(CopyStatus $status): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember(null, $site);
        $copy = $this->makeCopy($site, null, $status);

        $this->expectException(LoanRuleViolation::class);
        $this->service->borrow($member, $copy, null, $this->now);
    }

    public static function inactiveStatuses(): iterable
    {
        yield 'suspendu' => [MemberStatus::Suspended];
        yield 'expiré' => [MemberStatus::Expired];
    }

    #[DataProvider('inactiveStatuses')]
    public function testInactiveMemberCannotBorrow(MemberStatus $status): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember(null, $site, $status);

        $this->expectException(LoanRuleViolation::class);
        $this->service->borrow($member, $this->makeCopy($site), null, $this->now);
    }

    public function testMemberWhoseSubscriptionEndedCannotBorrow(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember(null, $site, MemberStatus::Active, $this->now->modify('-1 day')->setTime(0, 0));

        $this->expectException(LoanRuleViolation::class);
        $this->service->borrow($member, $this->makeCopy($site), null, $this->now);
    }

    public function testMemberWhoseSubscriptionEndsTodayCanStillBorrow(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember(null, $site, MemberStatus::Active, $this->now->setTime(0, 0));

        $loan = $this->service->borrow($member, $this->makeCopy($site), null, $this->now);

        self::assertNotNull($loan->getId());
    }
}