<?php

namespace App\Controller;

use App\Repository\AvionRepository;
use App\Repository\CategoryRepository;
use App\Repository\ServiceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/home', name: 'app_home', methods: ['GET'])]
    public function index(ServiceRepository $serviceRepository, CategoryRepository $categoryRepository, AvionRepository $avionRepository): Response
    {
        $services = $serviceRepository->findBy([], null, 3);
        $category = $categoryRepository->findBy([], null, 3);
        $avions = $avionRepository->findBy([], null, 3);


        return $this->render('pages/home/index.html.twig', [
            // 'controller_name' => 'HomeController',
            'services'=>$services,
            'category'=>$category,
            'avions'=>$avions,
        ]);
    }
}
