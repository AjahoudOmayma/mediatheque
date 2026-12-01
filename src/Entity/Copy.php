<?php

namespace App\Entity;

use App\Enum\CopyStatus;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Copy
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'copies')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Edition $edition = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $site = null;

    #[ORM\Column(length: 30, unique: true)]
    private ?string $barcode = null;

    #[ORM\Column(enumType: CopyStatus::class)]
    private CopyStatus $status = CopyStatus::Available;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $physicalState = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $acquiredAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBarcode(): ?string
    {
        return $this->barcode;
    }

    public function setBarcode(string $barcode): static
    {
        $this->barcode = $barcode;

        return $this;
    }

    public function getStatus(): ?CopyStatus
    {
        return $this->status;
    }

    public function setStatus(CopyStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getPhysicalState(): ?string
    {
        return $this->physicalState;
    }

    public function setPhysicalState(?string $physicalState): static
    {
        $this->physicalState = $physicalState;

        return $this;
    }

    public function getAcquiredAt(): ?\DateTimeImmutable
    {
        return $this->acquiredAt;
    }

    public function setAcquiredAt(?\DateTimeImmutable $acquiredAt): static
    {
        $this->acquiredAt = $acquiredAt;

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

    public function getSite(): ?Site
    {
        return $this->site;
    }

    public function setSite(?Site $site): static
    {
        $this->site = $site;

        return $this;
    }

        public function __toString(): string
    {
        return (string) $this->barcode;
    }

    
}