<?php

namespace App\Tests\Service;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Penalty;
use App\Entity\Site;
use App\Enum\CopyStatus;
use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use App\Exception\LoanRuleViolation;
use App\Service\LoanService;
use App\Tests\DatabaseTestCase;
use App\Tests\Support\CreatesDomainData;

class LoanReturnTest extends DatabaseTestCase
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

    /**
     * Emprunt à $this->now, puis retour $days jours plus tard (à 18 h).
     *
     * @return array{0: Loan, 1: Copy}
     */
    private function borrowThenReturnAfter(int $days, int $loanDays = 14, string $fine = '0.50', ?Site $returnSite = null): array
    {
        $site = $this->makeSite();
        $member = $this->makeMember($this->makePlan(loanDays: $loanDays, finePerDay: $fine), $site);
        $copy = $this->makeCopy($site);

        $loan = $this->service->borrow($member, $copy, null, $this->now);
        $this->service->returnLoan(
            $loan,
            $returnSite ?? $site,
            $this->now->modify("+{$days} days")->setTime(18, 0)
        );

        return [$loan, $copy];
    }

    /** @return Penalty[] */
    private function penaltiesOf(Loan $loan): array
    {
        return $this->em->getRepository(Penalty::class)->findBy(['loan' => $loan]);
    }

    public function testReturnOnTimeMakesCopyAvailableWithoutPenalty(): void
    {
        [$loan, $copy] = $this->borrowThenReturnAfter(10);

        self::assertNotNull($loan->getReturnedAt());
        self::assertSame(CopyStatus::Available, $copy->getStatus());
        self::assertSame([], $this->penaltiesOf($loan));
    }

    public function testReturnOnTheDueDateIsNotLate(): void
    {
        [$loan] = $this->borrowThenReturnAfter(14, loanDays: 14);

        self::assertSame([], $this->penaltiesOf($loan));
    }

    public function testLateReturnCreatesPenaltyBasedOnDaysLate(): void
    {
        [$loan] = $this->borrowThenReturnAfter(17, loanDays: 14, fine: '0.50');

        $penalties = $this->penaltiesOf($loan);

        self::assertCount(1, $penalties);
        self::assertSame('1.50', $penalties[0]->getAmount());
        self::assertSame(PenaltyReason::Late, $penalties[0]->getReason());
        self::assertSame(PenaltyStatus::Due, $penalties[0]->getStatus());
        self::assertSame($loan->getMember(), $penalties[0]->getMember());
    }

    public function testPenaltyUsesTheFinePerDayOfTheMemberPlan(): void
    {
        [$expensive] = $this->borrowThenReturnAfter(18, loanDays: 14, fine: '0.50');
        [$cheap] = $this->borrowThenReturnAfter(18, loanDays: 14, fine: '0.25');

        self::assertSame('2.00', $this->penaltiesOf($expensive)[0]->getAmount());
        self::assertSame('1.00', $this->penaltiesOf($cheap)[0]->getAmount());
    }

    public function testCopyReturnedOnAnotherSiteBelongsToThatSite(): void
    {
        $otherSite = $this->makeSite('Autre site');

        [$loan, $copy] = $this->borrowThenReturnAfter(5, returnSite: $otherSite);

        self::assertSame($otherSite, $copy->getSite());
        self::assertSame($otherSite, $loan->getReturnSite());
    }

    public function testCannotReturnTheSameLoanTwice(): void
    {
        [$loan, $copy] = $this->borrowThenReturnAfter(5);

        $this->expectException(LoanRuleViolation::class);
        $this->service->returnLoan($loan, $copy->getSite(), $this->now->modify('+6 days'));
    }

    public function testReturnedLoanFreesTheMemberLimit(): void
    {
        $site = $this->makeSite();
        $member = $this->makeMember($this->makePlan(maxLoans: 1), $site);
        $loan = $this->service->borrow($member, $this->makeCopy($site), null, $this->now);

        $this->service->returnLoan($loan, $site, $this->now->modify('+3 days'));
        $second = $this->service->borrow($member, $this->makeCopy($site), null, $this->now->modify('+3 days'));

        self::assertNotNull($second->getId());
        self::assertSame(1, $this->service->countCurrentLoans($member));
    }
}