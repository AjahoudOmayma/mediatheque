<?php

namespace App\Entity;

use App\Enum\ReservationStatus;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Reservation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Member $member = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Edition $edition = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $pickupSite = null;

    #[ORM\ManyToOne]
    private ?Copy $assignedCopy = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(enumType: ReservationStatus::class)]
    private ReservationStatus $status = ReservationStatus::Waiting;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $readyUntil = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getStatus(): ?ReservationStatus
    {
        return $this->status;
    }

    public function setStatus(ReservationStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getReadyUntil(): ?\DateTimeImmutable
    {
        return $this->readyUntil;
    }

    public function setReadyUntil(?\DateTimeImmutable $readyUntil): static
    {
        $this->readyUntil = $readyUntil;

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

    public function getEdition(): ?Edition
    {
        return $this->edition;
    }

    public function setEdition(?Edition $edition): static
    {
        $this->edition = $edition;

        return $this;
    }

    public function getPickupSite(): ?Site
    {
        return $this->pickupSite;
    }

    public function setPickupSite(?Site $pickupSite): static
    {
        $this->pickupSite = $pickupSite;

        return $this;
    }

    public function getAssignedCopy(): ?Copy
    {
        return $this->assignedCopy;
    }

    public function setAssignedCopy(?Copy $assignedCopy): static
    {
        $this->assignedCopy = $assignedCopy;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('Réservation n°%s', $this->id ?? '?');
    }
}