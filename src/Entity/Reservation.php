<?php
namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Vol $vol = null;

    #[ORM\Column]
    private ?\DateTime $dateReservation = null;

    #[ORM\Column(length: 255)]
    private ?string $statut = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $nombrePlaces = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $total = null;

    #[ORM\Column(length: 50)]
    private ?string $classe = null;

    // ⚡ Champ pour stocker les numéros des sièges
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $numerosPlaces = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getVol(): ?Vol
    {
        return $this->vol;
    }

    public function setVol(?Vol $vol): static
    {
        $this->vol = $vol;
        return $this;
    }

    public function getDateReservation(): ?\DateTime
    {
        return $this->dateReservation;
    }

    public function setDateReservation(\DateTime $dateReservation): static
    {
        $this->dateReservation = $dateReservation;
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

    public function getNombrePlaces(): ?int
    {
        return $this->nombrePlaces;
    }

    public function setNombrePlaces(int $nombrePlaces): static
    {
        $this->nombrePlaces = $nombrePlaces;
        return $this;
    }

    public function getTotal(): ?float
    {
        return $this->total;
    }

    public function setTotal(float $total): static
    {
        $this->total = $total;
        return $this;
    }

    public function getClasse(): ?string
    {
        return $this->classe;
    }

    public function setClasse(string $classe): static
    {
        $this->classe = $classe;
        return $this;
    }

    // ⚡ Nouveaux getters/setters pour les numéros de places
    public function getNumerosPlaces(): ?array
    {
        return $this->numerosPlaces;
    }

    public function setNumerosPlaces(array $numerosPlaces): static
    {
        $this->numerosPlaces = $numerosPlaces;
        return $this;
    }

    // Méthode existante pour calculer les places restantes
    public function getPlacesRestantes(): int
    {
        $classe = $this->getClasse();
        $vol = $this->getVol();

        if (!$vol || !$vol->getAvion()) {
            return 0;
        }

        $capaciteClasse = match ($classe) {
            'premium' => $vol->getAvion()->getCapacitePremium(),
            'business' => $vol->getAvion()->getCapaciteBusiness(),
            'first' => $vol->getAvion()->getCapaciteFirst(),
            default => $vol->getAvion()->getCapaciteEconomy(),
        };

        $placesReservees = array_reduce(
            $vol->getReservations()->toArray(),
            fn($carry, $r) => $carry + ($r->getClasse() === $classe ? $r->getNombrePlaces() : 0),
            0
        );

        return $capaciteClasse - $placesReservees;
    }
}
