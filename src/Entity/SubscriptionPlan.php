<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class SubscriptionPlan
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private ?string $name = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    private string $price = '0.00';

    #[ORM\Column]
    private int $maxLoans = 3;

    #[ORM\Column]
    private int $loanDays = 21;

    #[ORM\Column]
    private int $maxRenewals = 1;

    #[ORM\Column]
    private int $renewalDays = 14;

    #[ORM\Column]
    private int $maxReservations = 2;

    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    private string $finePerDay = '0.50';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getMaxLoans(): ?int
    {
        return $this->maxLoans;
    }

    public function setMaxLoans(int $maxLoans): static
    {
        $this->maxLoans = $maxLoans;

        return $this;
    }

    public function getLoanDays(): ?int
    {
        return $this->loanDays;
    }

    public function setLoanDays(int $loanDays): static
    {
        $this->loanDays = $loanDays;

        return $this;
    }

    public function getMaxRenewals(): ?int
    {
        return $this->maxRenewals;
    }

    public function setMaxRenewals(int $maxRenewals): static
    {
        $this->maxRenewals = $maxRenewals;

        return $this;
    }

    public function getRenewalDays(): ?int
    {
        return $this->renewalDays;
    }

    public function setRenewalDays(int $renewalDays): static
    {
        $this->renewalDays = $renewalDays;

        return $this;
    }

    public function getMaxReservations(): ?int
    {
        return $this->maxReservations;
    }

    public function setMaxReservations(int $maxReservations): static
    {
        $this->maxReservations = $maxReservations;

        return $this;
    }

    public function getFinePerDay(): ?string
    {
        return $this->finePerDay;
    }

    public function setFinePerDay(string $finePerDay): static
    {
        $this->finePerDay = $finePerDay;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
}