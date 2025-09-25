<?php

namespace App\Controller\Admin;

use App\Entity\Avion;
use App\Entity\Paiement;
use App\Entity\Reservation;
use App\Entity\User;
use App\Entity\Vol;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use App\Entity\ReservationHistorique;

class DashboardController extends AbstractDashboardController
{

    public function __construct(private EntityManagerInterface $em) {}

    #[Route('/admin', name: 'admin')]
    #[IsGranted('ROLE_ADMIN')]

    public function index(): Response
    {
        $totalUsers = $this->em->getRepository(User::class)->count([]);
        $totalVols = $this->em->getRepository(Vol::class)->count([]);
        $totalReservations = $this->em->getRepository(Reservation::class)->count([]);
        $totalAvions = $this->em->getRepository(Avion::class)->count([]);

        return $this->render('admin/dashboard.html.twig', [
            'totalUsers' => $totalUsers,
            'totalVols' => $totalVols,
            'totalReservations' => $totalReservations,
            'totalAvions' => $totalAvions,
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('PROJET AIRLINES');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-home');
        yield MenuItem::linkToCrud('Utilisateurs', 'fas fa-users', User::class);
        yield MenuItem::linkToCrud('Vols', 'fas fa-plane', Vol::class);
        yield MenuItem::linkToCrud('Avions', 'fas fa-plane-departure', Avion::class);
        yield MenuItem::linkToCrud('Reservations', 'fas fa-plane-departure', Reservation::class);
        yield MenuItem::linkToCrud('Paiement', 'fas fa-plane-departure', Paiement::class);
        yield MenuItem::linkToCrud('Historique Réservations', 'fa fa-history', ReservationHistorique::class);

        yield MenuItem::linkToLogout('Déconnexion', 'fa fa-sign-out-alt');
    }
    public function configureAssets(): Assets
    {
        return parent::configureAssets()
            ->addCssFile('assets/css/easyadmin-custom.css'); // après compilation
    }
}
