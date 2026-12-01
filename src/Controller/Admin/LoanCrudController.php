<?php

namespace App\Controller\Admin;

use App\Entity\Loan;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

class LoanCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Loan::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setDefaultSort(['loanedAt' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('member', 'Adhérent');
        yield AssociationField::new('copy', 'Exemplaire');
        yield DateTimeField::new('loanedAt', 'Emprunté le');
        yield DateField::new('dueAt', 'À rendre avant le');
        yield DateTimeField::new('returnedAt', 'Rendu le');
        yield IntegerField::new('renewals', 'Prolongations');
        yield AssociationField::new('loanSite', 'Site de prêt')->hideOnIndex();
        yield AssociationField::new('returnSite', 'Site de retour')->hideOnIndex();
        yield AssociationField::new('processedBy', 'Traité par')->hideOnIndex();
    }
}