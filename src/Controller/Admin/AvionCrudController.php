<?php
// src/Controller/Admin/AvionCrudController.php

namespace App\Controller\Admin;

use App\Entity\Avion;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

class AvionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Avion::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('modele', 'Nom / Modèle de l’avion'),

            TextField::new('codeAvion', 'Code Avion'),


            IntegerField::new('capacite', 'Capacité (nombre de sièges)'),

            IntegerField::new('capaciteEconomy', 'Capacité Économie'),
            IntegerField::new('capacitePremium', 'Capacité Premium'),
            IntegerField::new('capaciteBusiness', 'Capacité Business'),
            IntegerField::new('capaciteFirst', 'Capacité Première'),

            ChoiceField::new('statut', 'Statut')
                ->setChoices([
                    'En service' => 'en service',
                    'Maintenance' => 'maintenance',
                    'Hors service' => 'hors service',
                ]),

            ImageField::new('image', 'Image du modèle')
                ->setUploadDir('public/uploads/avions')
                ->setBasePath('uploads/avions')
                ->setRequired(false)
                ->setUploadedFileNamePattern('[randomhash].[extension]'),
        ];
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(TextFilter::new('modele'))
            ->add(NumericFilter::new('capacite'));
    }
}
