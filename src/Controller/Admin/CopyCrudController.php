<?php

namespace App\Controller\Admin;

use App\Entity\Copy;
use App\Enum\CopyStatus;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class CopyCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Copy::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('barcode', 'Code-barres');
        yield AssociationField::new('edition', 'Édition');
        yield AssociationField::new('site', 'Site');
        yield ChoiceField::new('status', 'Statut')->setChoices(CopyStatus::cases());
        yield TextField::new('physicalState', 'État physique');
        yield DateField::new('acquiredAt', 'Acquis le');
    }
}