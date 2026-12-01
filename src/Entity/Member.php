<?php

namespace App\Entity;

use App\Enum\MemberStatus;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Member
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?SubscriptionPlan $plan = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $homeSite = null;

    #[ORM\Column(length: 30, unique: true)]
    private ?string $cardNumber = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $subscriptionStart = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $subscriptionEnd = null;

    #[ORM\Column(enumType: MemberStatus::class)]
    private MemberStatus $status = MemberStatus::Active;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCardNumber(): ?string
    {
        return $this->cardNumber;
    }

    public function setCardNumber(string $cardNumber): static
    {
        $this->cardNumber = $cardNumber;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getSubscriptionStart(): ?\DateTimeImmutable
    {
        return $this->subscriptionStart;
    }

    public function setSubscriptionStart(\DateTimeImmutable $subscriptionStart): static
    {
        $this->subscriptionStart = $subscriptionStart;

        return $this;
    }

    public function getSubscriptionEnd(): ?\DateTimeImmutable
    {
        return $this->subscriptionEnd;
    }

    public function setSubscriptionEnd(\DateTimeImmutable $subscriptionEnd): static
    {
        $this->subscriptionEnd = $subscriptionEnd;

        return $this;
    }

    public function getStatus(): ?MemberStatus
    {
        return $this->status;
    }

    public function setStatus(MemberStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getPlan(): ?SubscriptionPlan
    {
        return $this->plan;
    }

    public function setPlan(?SubscriptionPlan $plan): static
    {
        $this->plan = $plan;

        return $this;
    }

    public function getHomeSite(): ?Site
    {
        return $this->homeSite;
    }

    public function setHomeSite(?Site $homeSite): static
    {
        $this->homeSite = $homeSite;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s (%s)', $this->user, $this->cardNumber);
    }
}