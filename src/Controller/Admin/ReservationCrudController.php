<?php
// src/Controller/Admin/ReservationCrudController.php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use App\Notification\ReservationNotification;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Twig\Environment;

class ReservationCrudController extends AbstractCrudController
{
    private Environment $twig;
    private ReservationNotification $notification;

    public function __construct(Environment $twig, ReservationNotification $notification)
    {
        $this->notification = $notification;
        $this->twig = $twig;
    }

    public static function getEntityFqcn(): string
    {
        return Reservation::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->onlyOnIndex(),

            AssociationField::new('user', 'Passager')->setRequired(true),
            AssociationField::new('vol', 'Vol')->setRequired(true),
            DateField::new('dateReservation', 'Date de réservation')->setRequired(true),

            ChoiceField::new('classe', 'Classe')
                ->setChoices([
                    'Économie' => 'economy',
                    'Premium' => 'premium',
                    'Business' => 'business',
                    'Première' => 'first'
                ])
                ->renderExpanded(false)
                ->renderAsBadges(),

            NumberField::new('nombrePlaces', 'Nombre de places'),

            NumberField::new('total', 'Total (€)')
                ->setFormTypeOption('disabled', true), // lecture seule

            // <-- Champ pour afficher les numéros de places
            ArrayField::new('numerosPlaces', 'Numéros de places')
                ->formatValue(function ($value, $reservation) {
                    // $value est le JSON/tableau stocké
                    return is_array($value) ? implode(', ', $value) : '';
                })
                ->setFormTypeOption('disabled', true), // lecture seule dans le formulaire

            NumberField::new('placesRestantes', 'Places restantes')
                ->formatValue(function ($value, Reservation $reservation) {
                    $vol = $reservation->getVol();
                    if (!$vol)
                        return 0;

                    $classe = $reservation->getClasse();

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
                })
                ->setFormTypeOption('disabled', true),

            ChoiceField::new('statut', 'Statut')->setChoices([
                'En attente' => 'en_attente',
                'Confirmée' => 'confirmee',
                'Annulée' => 'annulee',
            ])->setRequired(true),

            DateTimeField::new('dateReservation', 'Date de réservation')
                ->onlyOnDetail()
                ->setFormat('dd/MM/yyyy HH:mm'),
        ];
    }

    public function configureActions(Actions $actions): Actions
    {
        $ticketAction = Action::new('ticket', 'Billet PDF')
            ->linkToRoute('reservation_ticket', fn(Reservation $reservation): array => ['id' => $reservation->getId()])
            ->setCssClass('btn btn-primary')
            ->setIcon('fa fa-file-pdf');

        return $actions
            ->add(Crud::PAGE_INDEX, $ticketAction)
            ->add(Crud::PAGE_DETAIL, $ticketAction)
             ->disable(Action::DELETE);
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!($entityInstance instanceof Reservation)) {
            return;
        }

        $vol = $entityInstance->getVol();
        $avion = $vol->getAvion();
        $classe = $entityInstance->getClasse();
        $nbPlaces = $entityInstance->getNombrePlaces();

        // --- Vérification des places restantes ---
        $placesRestantes = $vol->getPlacesRestantes($classe) ?? 0;
        $ancienNumeros = $entityInstance->getNumerosPlaces() ?? [];
        $ancienNombre = count($ancienNumeros);

        // Calcul du nombre de places réellement disponibles pour cette modification
        $placesDisponibles = $placesRestantes + $ancienNombre;

        if ($placesDisponibles <= 0) {
            throw new \Exception(sprintf(
                'Il n\'y a plus de places disponibles dans la classe %s.',
                $classe
            ));
        }

        if ($placesDisponibles < $nbPlaces) {
            throw new \Exception(sprintf(
                'Plus assez de places disponibles dans la classe %s. Il reste %d siège%s.',
                $classe,
                max(0, $placesDisponibles),
                max(0, $placesDisponibles) > 1 ? 's' : ''
            ));
        }

        // --- Gestion des numéros de places ---
        $prefixClasse = [
            'economy' => 'E',
            'premium' => 'P',
            'business' => 'B',
            'first' => 'F',
        ][$classe];

        // Récupérer les sièges déjà pris dans cette classe, sauf la réservation en cours
        $placesOccupees = [];
        foreach ($vol->getReservations() as $res) {
            if ($res === $entityInstance)
                continue;
            if ($res->getClasse() === $classe && is_array($res->getNumerosPlaces())) {
                $placesOccupees = array_merge($placesOccupees, $res->getNumerosPlaces());
            }
        }

        if ($nbPlaces < $ancienNombre) {
            // On retire les derniers numéros si on réduit le nombre de places
            $numeros = array_slice($ancienNumeros, 0, $nbPlaces);
            $entityInstance->setNumerosPlaces($numeros);
        } elseif ($nbPlaces > $ancienNombre) {
            // On ajoute les nouveaux numéros
            $nouveauxNumeros = [];
            $numero = 1;
            while (count($nouveauxNumeros) < ($nbPlaces - $ancienNombre)) {
                $codeSiege = $prefixClasse . $numero;
                if (!in_array($codeSiege, $placesOccupees) && !in_array($codeSiege, $ancienNumeros)) {
                    $nouveauxNumeros[] = $codeSiege;
                }
                $numero++;
            }
            $entityInstance->setNumerosPlaces(array_merge($ancienNumeros, $nouveauxNumeros));
        } elseif ($nbPlaces === $ancienNombre && empty($ancienNumeros)) {
            // Cas d'ajout initial
            $nouveauxNumeros = [];
            $numero = 1;
            while (count($nouveauxNumeros) < $nbPlaces) {
                $codeSiege = $prefixClasse . $numero;
                if (!in_array($codeSiege, $placesOccupees)) {
                    $nouveauxNumeros[] = $codeSiege;
                }
                $numero++;
            }
            $entityInstance->setNumerosPlaces($nouveauxNumeros);
        }

        // --- Calcul du prix total ---
        $coeffs = [
            'economy' => 1,
            'premium' => 1.5,
            'business' => 2,
            'first' => 3
        ];
        $prixVol = $vol->getPrix();
        $total = $prixVol * $coeffs[$classe] * $nbPlaces;
        $entityInstance->setTotal($total);

        // --- Enregistrement ---
        parent::persistEntity($entityManager, $entityInstance);

        // --- Envoi email avec PDF ---
        $this->notification->sendReservationConfirmation($entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!($entityInstance instanceof Reservation)) {
            return;
        }

        // Avant modification
        $avant = [
            'nombrePlaces' => $entityInstance->getNombrePlaces(),
            'total' => $entityInstance->getTotal(),
            'statut' => $entityInstance->getStatut(),
            'numerosPlaces' => $entityInstance->getNumerosPlaces(),
        ];

        $vol = $entityInstance->getVol();
        $avion = $vol->getAvion();
        $classe = $entityInstance->getClasse();
        $nbPlaces = $entityInstance->getNombrePlaces();

        // --- Vérification des places restantes ---
        $placesRestantes = $vol->getPlacesRestantes($classe) ?? 0;
        $ancienNumeros = $entityInstance->getNumerosPlaces() ?? [];
        $ancienNombre = count($ancienNumeros);

        // Calcul du nombre de places réellement disponibles pour cette modification
        $placesDisponibles = $placesRestantes + $ancienNombre;

        if ($placesDisponibles <= 0) {
            throw new \Exception(sprintf(
                'Il n\'y a plus de places disponibles dans la classe %s.',
                $classe
            ));
        }

        if ($placesDisponibles < $nbPlaces) {
            throw new \Exception(sprintf(
                'Plus assez de places disponibles dans la classe %s. Il reste %d siège%s.',
                $classe,
                max(0, $placesDisponibles),
                max(0, $placesDisponibles) > 1 ? 's' : ''
            ));
        }

        // --- Gestion des numéros de places ---
        $prefixClasse = [
            'economy' => 'E',
            'premium' => 'P',
            'business' => 'B',
            'first' => 'F',
        ][$classe];

        // Récupérer les sièges déjà pris dans cette classe, sauf la réservation en cours
        $placesOccupees = [];
        foreach ($vol->getReservations() as $res) {
            if ($res === $entityInstance)
                continue;
            if ($res->getClasse() === $classe && is_array($res->getNumerosPlaces())) {
                $placesOccupees = array_merge($placesOccupees, $res->getNumerosPlaces());
            }
        }

        if ($nbPlaces < $ancienNombre) {
            // On retire les derniers numéros si on réduit le nombre de places
            $numeros = array_slice($ancienNumeros, 0, $nbPlaces);
            $entityInstance->setNumerosPlaces($numeros);
        } elseif ($nbPlaces > $ancienNombre) {
            // On ajoute les nouveaux numéros
            $nouveauxNumeros = [];
            $numero = 1;
            while (count($nouveauxNumeros) < ($nbPlaces - $ancienNombre)) {
                $codeSiege = $prefixClasse . $numero;
                if (!in_array($codeSiege, $placesOccupees) && !in_array($codeSiege, $ancienNumeros)) {
                    $nouveauxNumeros[] = $codeSiege;
                }
                $numero++;
            }
            $entityInstance->setNumerosPlaces(array_merge($ancienNumeros, $nouveauxNumeros));
        } elseif ($nbPlaces === $ancienNombre && empty($ancienNumeros)) {
            // Cas d'ajout initial
            $nouveauxNumeros = [];
            $numero = 1;
            while (count($nouveauxNumeros) < $nbPlaces) {
                $codeSiege = $prefixClasse . $numero;
                if (!in_array($codeSiege, $placesOccupees)) {
                    $nouveauxNumeros[] = $codeSiege;
                }
                $numero++;
            }
            $entityInstance->setNumerosPlaces($nouveauxNumeros);
        }

        // --- Calcul du prix total ---
        $coeffs = [
            'economy' => 1,
            'premium' => 1.5,
            'business' => 2,
            'first' => 3
        ];
        $prixVol = $vol->getPrix();
        $total = $prixVol * $coeffs[$classe] * $nbPlaces;
        $entityInstance->setTotal($total);

        parent::updateEntity($entityManager, $entityInstance);

        // Après modification
        $apres = [
            'nombrePlaces' => $entityInstance->getNombrePlaces(),
            'total' => $entityInstance->getTotal(),
            'statut' => $entityInstance->getStatut(),
            'numerosPlaces' => $entityInstance->getNumerosPlaces(),
        ];

        $this->historiser($entityManager, $entityInstance, 'modification', $avant, $apres);
    }



    #[Route('/reservation/{id}/ticket', name: 'reservation_ticket')]
    public function generateTicketPdf(Reservation $reservation): Response
    {
        if ($reservation->getStatut() !== 'confirmee') {
            throw new NotFoundHttpException("Réservation non confirmée. Billet indisponible.");
        }

        $options = new Options();
        $options->set('defaultFont', 'Arial');

        $dompdf = new Dompdf($options);

        $html = $this->twig->render('pdf/ticket.html.twig', [
            'reservation' => $reservation,
        ]);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="billet-reservation-' . $reservation->getId() . '.pdf"',
        ]);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('vol'))
            ->add(EntityFilter::new('user'))
            ->add(DateTimeFilter::new('dateReservation'))
            ->add(ChoiceFilter::new('statut')->setChoices([
                'Confirmée' => 'confirmee',
                'En attente' => 'en_attente',
                'Annulée' => 'annulee',
            ]));
    }

    private function historiser(EntityManagerInterface $entityManager, Reservation $reservation, string $action, array $avant, ?array $apres = null)
    {
        $historique = new \App\Entity\ReservationHistorique();
        $historique->setReservation($reservation);
        $historique->setAction($action);
        $historique->setDonneesAvant($avant);
        $historique->setDonneesApres($apres);
        $historique->setDateAction(new \DateTime());
        $historique->setUtilisateur($reservation->getUser() ? $reservation->getUser()->getEmail() : null);
        $entityManager->persist($historique);
        $entityManager->flush();
    }
}
