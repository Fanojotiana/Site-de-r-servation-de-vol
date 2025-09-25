<?php
// src/Controller/Admin/VolCrudController.php

namespace App\Controller\Admin;

use App\Entity\Vol;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;


class VolCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Vol::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('code', 'Code du vol')->setRequired(true),
            TextField::new('numeroVol', 'Numéro de vol'),

            TextField::new('depart', 'Aéroport de départ'),
            TextField::new('destination', 'Aéroport d’arrivée'),

            DateTimeField::new('dateDepart', 'Heure de départ'),
            DateTimeField::new('dateArrivee', 'Heure d’arrivée'),

            AssociationField::new('avion', 'Avion utilisé'),

            MoneyField::new('prix', 'Prix')
                ->setCurrency('EUR')
                ->setStoredAsCents(false),

            ChoiceField::new('statut', 'Statut')
                ->setChoices([
                    'Prévu' => 'prévu',
                    'Retardé' => 'retardé',
                    'Annulé' => 'annulé',
                ])
                ->renderAsBadges([
                    'prévu' => 'success',
                    'retardé' => 'warning',
                    'annulé' => 'danger',
                ])
        ];
    }
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(TextFilter::new('numeroVol', 'Numéro de vol'))
            ->add(TextFilter::new('depart'))
            ->add(TextFilter::new('destination'))
            ->add(DateTimeFilter::new('dateDepart'))
            ->add(NumericFilter::new('prix'))
            ->add(ChoiceFilter::new('statut')->setChoices([
                'Prévu' => 'prévu',
                'Retardé' => 'retardé',
                'Annulé' => 'annulé',
            ]));

    }
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setSearchFields(['numeroVol', 'depart', 'destination', 'avion.modele'])
            ->setDefaultSort(['dateDepart' => 'DESC'])
            ->setPaginatorPageSize(10);

    }

}
