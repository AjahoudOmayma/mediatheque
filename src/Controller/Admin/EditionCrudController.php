<?php

namespace App\Controller\Admin;

use App\Entity\Edition;
use App\Enum\EditionFormat;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class EditionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Edition::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('work', 'Œuvre');
        yield TextField::new('title', 'Titre de l\'édition');
        yield TextField::new('isbn', 'ISBN');
        yield TextField::new('publisher', 'Éditeur');
        yield IntegerField::new('publicationYear', 'Année');
        yield ChoiceField::new('format', 'Format')->setChoices(EditionFormat::cases());
        yield TextField::new('language', 'Langue');
        yield TextField::new('coverUrl', 'Couverture (URL)')->hideOnIndex();
        yield BooleanField::new('needsReview', 'À vérifier');
        yield ChoiceField::new('source', 'Source')->setChoices([
            'Saisie manuelle' => 'manual',
            'Open Library' => 'open_library',
        ]);
    }
}