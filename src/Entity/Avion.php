<?php

namespace App\Entity;

use App\Repository\AvionRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use App\Entity\Vol;

#[ORM\Entity(repositoryClass: AvionRepository::class)]
class Avion
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $modele = null;

    #[ORM\Column(type: 'integer')]
    private ?int $capaciteEconomy = 0;

    #[ORM\Column(type: 'integer')]
    private ?int $capacitePremium = 0;

    #[ORM\Column(type: 'integer')]
    private ?int $capaciteBusiness = 0;

    #[ORM\Column(type: 'integer')]
    private ?int $capaciteFirst = 0;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $capacite = null; // capacité totale, facultatif

    #[ORM\Column(length: 255)]
    private ?string $codeAvion = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(length: 255)]
    private ?string $statut = null;

    /**
     * @var Collection<int, Vol>
     */
    #[ORM\OneToMany(mappedBy: 'avion', targetEntity: Vol::class)]
    private Collection $vols;

    public function __construct()
    {
        $this->vols = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->modele ?? 'Avion n°' . $this->id;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getModele(): ?string
    {
        return $this->modele;
    }

    public function setModele(string $modele): static
    {
        $this->modele = $modele;
        return $this;
    }

    public function getCapacite(): ?int
    {
        return $this->capacite;
    }

    public function setCapacite(?int $capacite): static
    {
        $this->capacite = $capacite;
        return $this;
    }

    public function getCapaciteEconomy(): int
    {
        return $this->capaciteEconomy;
    }

    public function setCapaciteEconomy(int $capaciteEconomy): static
    {
        $this->capaciteEconomy = $capaciteEconomy;
        return $this;
    }

    public function getCapacitePremium(): int
    {
        return $this->capacitePremium;
    }

    public function setCapacitePremium(int $capacitePremium): static
    {
        $this->capacitePremium = $capacitePremium;
        return $this;
    }

    public function getCapaciteBusiness(): int
    {
        return $this->capaciteBusiness;
    }

    public function setCapaciteBusiness(int $capaciteBusiness): static
    {
        $this->capaciteBusiness = $capaciteBusiness;
        return $this;
    }

    public function getCapaciteFirst(): int
    {
        return $this->capaciteFirst;
    }

    public function setCapaciteFirst(int $capaciteFirst): static
    {
        $this->capaciteFirst = $capaciteFirst;
        return $this;
    }

    public function getCodeAvion(): ?string
    {
        return $this->codeAvion;
    }

    public function setCodeAvion(string $codeAvion): static
    {
        $this->codeAvion = $codeAvion;
        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;
        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;
        return $this;
    }

    /**
     * @return Collection<int, Vol>
     */
    public function getVols(): Collection
    {
        return $this->vols;
    }

    public function addVol(Vol $vol): static
    {
        if (!$this->vols->contains($vol)) {
            $this->vols->add($vol);
            $vol->setAvion($this);
        }
        return $this;
    }

    public function removeVol(Vol $vol): static
    {
        if ($this->vols->removeElement($vol) && $vol->getAvion() === $this) {
            $vol->setAvion(null);
        }
        return $this;
    }
}
