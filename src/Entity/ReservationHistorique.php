<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\ReservationHistoriqueRepository;

#[ORM\Entity(repositoryClass: ReservationHistoriqueRepository::class)]
class ReservationHistorique
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Reservation::class)]
    private ?Reservation $reservation = null;

    #[ORM\Column(type: 'string', length: 50)]
    private string $action;

    #[ORM\Column(type: 'json')]
    private array $donneesAvant = [];

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $donneesApres = null;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $dateAction;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $utilisateur = null;

    // -----------------------
    // Getters & Setters
    // -----------------------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReservation(): ?Reservation
    {
        return $this->reservation;
    }

    public function setReservation(?Reservation $reservation): self
    {
        $this->reservation = $reservation;
        return $this;
    }

    public function getAction(): ?string
    {
        return $this->action;
    }

    public function setAction(string $action): self
    {
        $this->action = $action;
        return $this;
    }

    public function getDonneesAvant(): array
    {
        return $this->donneesAvant;
    }

    public function setDonneesAvant(array $donneesAvant): self
    {
        $this->donneesAvant = $donneesAvant;
        return $this;
    }

    public function getDonneesApres(): ?array
    {
        return $this->donneesApres;
    }

    public function setDonneesApres(?array $donneesApres): self
    {
        $this->donneesApres = $donneesApres;
        return $this;
    }

    public function getDateAction(): ?\DateTimeInterface
    {
        return $this->dateAction;
    }

    public function setDateAction(\DateTimeInterface $dateAction): self
    {
        $this->dateAction = $dateAction;
        return $this;
    }

    public function getUtilisateur(): ?string
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?string $utilisateur): self
    {
        $this->utilisateur = $utilisateur;
        return $this;
    }
}
