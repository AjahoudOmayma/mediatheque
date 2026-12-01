<?php

namespace App\Controller\Admin;

use App\Entity\Transfer;
use App\Enum\TransferStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

class TransferCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Transfer::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setDefaultSort(['requestedAt' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('copy', 'Exemplaire');
        yield AssociationField::new('fromSite', 'Site de départ');
        yield AssociationField::new('toSite', 'Site d\'arrivée');
        yield AssociationField::new('reservation', 'Réservation liée');
        yield ChoiceField::new('status', 'Statut')->setChoices(TransferStatus::cases());
        yield DateTimeField::new('requestedAt', 'Demandé le');
        yield DateTimeField::new('receivedAt', 'Reçu le');
    }
}