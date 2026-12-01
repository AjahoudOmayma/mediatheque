<?php

namespace App\Entity;

use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Penalty
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Member $member = null;

    #[ORM\ManyToOne]
    private ?Loan $loan = null;

    #[ORM\ManyToOne]
    private ?Copy $copy = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    private string $amount = '0.00';

    #[ORM\Column(enumType: PenaltyReason::class)]
    private PenaltyReason $reason = PenaltyReason::Late;

    #[ORM\Column(enumType: PenaltyStatus::class)]
    private PenaltyStatus $status = PenaltyStatus::Due;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAmount(): ?string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getReason(): ?PenaltyReason
    {
        return $this->reason;
    }

    public function setReason(PenaltyReason $reason): static
    {
        $this->reason = $reason;

        return $this;
    }

    public function getStatus(): ?PenaltyStatus
    {
        return $this->status;
    }

    public function setStatus(PenaltyStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function setPaidAt(?\DateTimeImmutable $paidAt): static
    {
        $this->paidAt = $paidAt;

        return $this;
    }

    public function getMember(): ?Member
    {
        return $this->member;
    }

    public function setMember(?Member $member): static
    {
        $this->member = $member;

        return $this;
    }

    public function getLoan(): ?Loan
    {
        return $this->loan;
    }

    public function setLoan(?Loan $loan): static
    {
        $this->loan = $loan;

        return $this;
    }

    public function getCopy(): ?Copy
    {
        return $this->copy;
    }

    public function setCopy(?Copy $copy): static
    {
        $this->copy = $copy;

        return $this;
    }
}
