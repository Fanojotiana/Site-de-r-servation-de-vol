<?php

namespace App\Controller\Admin;

use App\Entity\ReservationHistorique;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

class ReservationHistoriqueCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ReservationHistorique::class;
    }

    public function annulerReservation($entityManager, $reservation)
    {
        // Lorsque tu annules une réservation
        $reservation->setStatut('annulée');
        $entityManager->flush();
        $this->historiserAnnulation($entityManager, $reservation);
    }
}
