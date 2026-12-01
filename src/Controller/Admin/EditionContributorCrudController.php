<?php

namespace App\Controller\Admin;

use App\Entity\EditionContributor;
use App\Enum\ContributorRole;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

class EditionContributorCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return EditionContributor::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('edition', 'Édition');
        yield AssociationField::new('contributor', 'Contributeur');
        yield ChoiceField::new('role', 'Rôle')->setChoices(ContributorRole::cases());
    }
}