<?php

namespace App\Controller\Admin;

use App\Entity\Penalty;
use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class PenaltyCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Penalty::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('member', 'Adhérent');
        yield ChoiceField::new('reason', 'Motif')->setChoices(PenaltyReason::cases());
        yield TextField::new('amount', 'Montant');
        yield ChoiceField::new('status', 'Statut')->setChoices(PenaltyStatus::cases());
        yield AssociationField::new('loan', 'Prêt concerné')->hideOnIndex();
        yield AssociationField::new('copy', 'Exemplaire concerné')->hideOnIndex();
        yield DateTimeField::new('createdAt', 'Créée le');
        yield DateTimeField::new('paidAt', 'Payée le');
    }
}