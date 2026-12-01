<?php

namespace App\Controller\Admin;

use App\Entity\Member;
use App\Enum\MemberStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class MemberCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Member::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setDefaultSort(['cardNumber' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('cardNumber', 'N° de carte');
        yield AssociationField::new('user', 'Compte');
        yield AssociationField::new('plan', 'Formule');
        yield AssociationField::new('homeSite', 'Site habituel');
        yield TextField::new('phone', 'Téléphone')->hideOnIndex();
        yield DateField::new('subscriptionStart', 'Début d\'abonnement');
        yield DateField::new('subscriptionEnd', 'Fin d\'abonnement');
        yield ChoiceField::new('status', 'Statut')->setChoices(MemberStatus::cases());
    }
}