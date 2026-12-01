<?php

namespace App\Entity;

use App\Enum\ContributorRole;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class EditionContributor
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'contributors')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Edition $edition = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Contributor $contributor = null;

    #[ORM\Column(enumType: ContributorRole::class)]
    private ContributorRole $role = ContributorRole::Author;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRole(): ?ContributorRole
    {
        return $this->role;
    }

    public function setRole(ContributorRole $role): static
    {
        $this->role = $role;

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

    public function getContributor(): ?Contributor
    {
        return $this->contributor;
    }

    public function setContributor(?Contributor $contributor): static
    {
        $this->contributor = $contributor;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s (%s)', $this->contributor, $this->role->value);
    }
}