<?php

namespace App\Entity;

use App\Repository\VolRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Avion;          // Pense à importer l'entité Avion
use App\Entity\Reservation;

#[ORM\Entity(repositoryClass: VolRepository::class)]
class Vol
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: "string", length: 50)]
    private ?string $code = null;

    #[ORM\Column(length: 255)]
    private ?string $numeroVol = null;

    #[ORM\Column(length: 255)]
    private ?string $depart = null;

    #[ORM\Column(length: 255)]
    private ?string $destination = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTime $dateDepart = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTime $dateArrivee = null;

    #[ORM\Column]
    private ?float $prix = null;

    #[ORM\Column(length: 255)]
    private ?string $statut = null;

    // --> relation ManyToOne vers Avion
    #[ORM\ManyToOne(targetEntity: Avion::class, inversedBy: 'vols')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Avion $avion = null;

    /**
     * @var Collection<int, Reservation>
     */
    #[ORM\OneToMany(mappedBy: 'vol', targetEntity: Reservation::class, cascade: ['persist', 'remove'])]
    private Collection $reservations;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
    }

    // src/Entity/Vol.php
    public function __toString(): string
    {
        return $this->numeroVol . ' - ' . $this->destination; // ou toute autre représentation lisible
    }

    // ... getters et setters classiques pour id, numeroVol, depart, destination, dateDepart, dateArrivee, prix, statut

    public function getAvion(): ?Avion
    {
        return $this->avion;
    }

    public function setAvion(?Avion $avion): static
    {
        $this->avion = $avion;

        return $this;
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): static
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setVol($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getVol() === $this) {
                $reservation->setVol(null);
            }
        }

        return $this;
    }

    // Les autres getters/setters pour les autres propriétés (id, numeroVol, depart, etc.)
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroVol(): ?string
    {
        return $this->numeroVol;
    }

    public function setNumeroVol(string $numeroVol): static
    {
        $this->numeroVol = $numeroVol;

        return $this;
    }

    public function getDepart(): ?string
    {
        return $this->depart;
    }

    public function setDepart(string $depart): static
    {
        $this->depart = $depart;

        return $this;
    }

    public function getDestination(): ?string
    {
        return $this->destination;
    }

    public function setDestination(string $destination): static
    {
        $this->destination = $destination;

        return $this;
    }

    public function getDateDepart(): ?\DateTime
    {
        return $this->dateDepart;
    }

    public function setDateDepart(\DateTime $dateDepart): static
    {
        $this->dateDepart = $dateDepart;

        return $this;
    }

    public function getDateArrivee(): ?\DateTime
    {
        return $this->dateArrivee;
    }

    public function setDateArrivee(\DateTime $dateArrivee): static
    {
        $this->dateArrivee = $dateArrivee;

        return $this;
    }

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): static
    {
        $this->prix = $prix;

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
    // Getter pour code
    public function getCode(): ?string
    {
        return $this->code;
    }

    // Setter si besoin
    public function setCode(string $code): self
    {
        $this->code = $code;
        return $this;
    }
    // Dans ton entité Vol ou un service
    // src/Entity/Vol.php

    public function getPlacesRestantes(string $classe): int
    {
        $capacite = match ($classe) {
            'economy' => $this->getAvion()->getCapaciteEconomy(),
            'premium' => $this->getAvion()->getCapacitePremium(),
            'business' => $this->getAvion()->getCapaciteBusiness(),
            'first' => $this->getAvion()->getCapaciteFirst(),
            default => 0,
        };

        $reservationsExistantes = $this->getReservations()
            ->filter(fn($r) => $r->getClasse() === $classe)
            ->reduce(fn($total, $r) => $total + $r->getNombrePlaces(), 0);

        return $capacite - $reservationsExistantes;
    }



}
