<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\PasswordField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserCrudController extends AbstractCrudController
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            EmailField::new('email'),
            TextField::new('password')
                ->onlyOnForms()
                ->setRequired($pageName === 'new'),

            TextField::new('username'),

            ChoiceField::new('roles')
                ->setChoices([
                    'Passager' => 'ROLE_PASSAGER',
                    'Agent' => 'ROLE_AGENT',
                    'Admin' => 'ROLE_ADMIN',
                ])
                ->allowMultipleChoices()
                ->renderExpanded(), // checkbox

            ImageField::new('avatar')
                ->setUploadDir('public/uploads/avatars')
                ->setBasePath('uploads/avatars')
                ->setRequired(false)
                ->setUploadedFileNamePattern('[randomhash].[extension]'),
        ];
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof User && $entityInstance->getPassword()) {
            $hashedPassword = $this->passwordHasher->hashPassword($entityInstance, $entityInstance->getPassword());
            $entityInstance->setPassword($hashedPassword);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->update(Action::INDEX, Action::EDIT, function (Action $action) {
                // Par exemple changer l'icône ou le label
                return $action->setLabel('Modifier')->setIcon('fa fa-edit');
            })
            ->update(Action::INDEX, Action::DELETE, function (Action $action) {
                return $action->setLabel('Supprimer')->setIcon('fa fa-trash');
            });
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(TextFilter::new('email'))
            ->add(TextFilter::new('Username'))
            // ->add(TextFilter::new('prenom'))
            ->add(ChoiceFilter::new('roles')->setChoices([
                'Admin' => 'ROLE_ADMIN',
                'Passager' => 'ROLE_USER',
            ]));
    }

}
