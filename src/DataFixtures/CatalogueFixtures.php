<?php

namespace App\DataFixtures;

use App\Entity\Contributor;
use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\EditionContributor;
use App\Entity\Site;
use App\Entity\Work;
use App\Enum\ContributorRole;
use App\Enum\CopyStatus;
use App\Enum\EditionFormat;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class CatalogueFixtures extends Fixture implements DependentFixtureInterface
{
    // titre, langue d'origine, format, éditeur, [[contributeur, rôle], ...]
    private const WORKS = [
        // --- Livres ---
        ['Les Misérables', 'fr', 'book', 'Gallimard', [['Victor Hugo', 'author']]],
        ['Notre-Dame de Paris', 'fr', 'book', 'Folio', [['Victor Hugo', 'author']]],
        ['L\'Étranger', 'fr', 'book', 'Folio', [['Albert Camus', 'author']]],
        ['La Peste', 'fr', 'book', 'Folio', [['Albert Camus', 'author']]],
        ['Le Petit Prince', 'fr', 'book', 'Gallimard', [['Antoine de Saint-Exupéry', 'author']]],
        ['Madame Bovary', 'fr', 'book', 'Le Livre de Poche', [['Gustave Flaubert', 'author']]],
        ['Germinal', 'fr', 'book', 'Le Livre de Poche', [['Émile Zola', 'author']]],
        ['Le Comte de Monte-Cristo', 'fr', 'book', 'Folio', [['Alexandre Dumas', 'author']]],
        ['Bonjour tristesse', 'fr', 'book', 'Pocket', [['Françoise Sagan', 'author']]],
        ['Candide', 'fr', 'book', 'Le Livre de Poche', [['Voltaire', 'author']]],
        ['Harry Potter à l\'école des sorciers', 'en', 'book', 'Gallimard Jeunesse', [['J.K. Rowling', 'author'], ['Jean-François Ménard', 'translator']]],
        ['1984', 'en', 'book', 'Folio', [['George Orwell', 'author'], ['Amélie Audiberti', 'translator']]],
        ['Le Seigneur des anneaux', 'en', 'book', 'Christian Bourgois', [['J.R.R. Tolkien', 'author'], ['Francis Ledoux', 'translator']]],
        ['Fahrenheit 451', 'en', 'book', 'Folio', [['Ray Bradbury', 'author'], ['Jacques Chambon', 'translator']]],
        ['Dune', 'en', 'book', 'Pocket', [['Frank Herbert', 'author'], ['Michel Demuth', 'translator']]],
        ['Cent ans de solitude', 'es', 'book', 'Points', [['Gabriel García Márquez', 'author'], ['Claude Durand', 'translator']]],
        ['Le Nom de la rose', 'it', 'book', 'Le Livre de Poche', [['Umberto Eco', 'author'], ['Jean-Noël Schifano', 'translator']]],
        ['L\'Alchimiste', 'pt', 'book', 'Le Livre de Poche', [['Paulo Coelho', 'author'], ['Jean Orecchioni', 'translator']]],
        ['L\'Amie prodigieuse', 'it', 'book', 'Folio', [['Elena Ferrante', 'author'], ['Elsa Damien', 'translator']]],
        ['Sapiens', 'en', 'book', 'Albin Michel', [['Yuval Noah Harari', 'author'], ['Pierre-Emmanuel Dauzat', 'translator']]],
        ['Le Pain nu', 'ar', 'book', 'Points', [['Mohamed Choukri', 'author'], ['Tahar Ben Jelloun', 'translator']]],
        ['La Boîte à merveilles', 'fr', 'book', 'Points', [['Ahmed Sefrioui', 'author']]],
        ['Le Passé simple', 'fr', 'book', 'Denoël', [['Driss Chraïbi', 'author']]],
        ['L\'Enfant de sable', 'fr', 'book', 'Points', [['Tahar Ben Jelloun', 'author']]],
        ['Les Hirondelles de Kaboul', 'fr', 'book', 'Pocket', [['Yasmina Khadra', 'author']]],
        ['Le Meilleur des mondes', 'en', 'book', 'Pocket', [['Aldous Huxley', 'author'], ['Jules Castier', 'translator']]],
        ['Voyage au bout de la nuit', 'fr', 'book', 'Folio', [['Louis-Ferdinand Céline', 'author']]],
        ['Les Fleurs du mal', 'fr', 'book', 'Le Livre de Poche', [['Charles Baudelaire', 'author']]],
        // --- Bandes dessinées ---
        ['Astérix le Gaulois', 'fr', 'comic', 'Hachette', [['René Goscinny', 'author'], ['Albert Uderzo', 'illustrator']]],
        ['Tintin au Tibet', 'fr', 'comic', 'Casterman', [['Hergé', 'author'], ['Hergé', 'illustrator']]],
        ['Lucky Luke : La Ballade des Dalton', 'fr', 'comic', 'Dupuis', [['René Goscinny', 'author'], ['Morris', 'illustrator']]],
        ['Persépolis', 'fr', 'comic', 'L\'Association', [['Marjane Satrapi', 'author'], ['Marjane Satrapi', 'illustrator']]],
        ['Maus', 'en', 'comic', 'Flammarion', [['Art Spiegelman', 'author'], ['Art Spiegelman', 'illustrator'], ['Judith Ertel', 'translator']]],
        ['Blake et Mortimer : Le Secret de l\'Espadon', 'fr', 'comic', 'Blake et Mortimer', [['Edgar P. Jacobs', 'author'], ['Edgar P. Jacobs', 'illustrator']]],
        ['L\'Arabe du futur', 'fr', 'comic', 'Allary Éditions', [['Riad Sattouf', 'author'], ['Riad Sattouf', 'illustrator']]],
        ['Gaston Lagaffe', 'fr', 'comic', 'Dupuis', [['André Franquin', 'author'], ['André Franquin', 'illustrator']]],
        ['Les Schtroumpfs noirs', 'fr', 'comic', 'Dupuis', [['Peyo', 'author'], ['Peyo', 'illustrator']]],
        ['Blacksad', 'fr', 'comic', 'Dargaud', [['Juan Díaz Canales', 'author'], ['Juanjo Guarnido', 'illustrator']]],
        ['Akira', 'ja', 'comic', 'Glénat', [['Katsuhiro Otomo', 'author'], ['Katsuhiro Otomo', 'illustrator']]],
        ['One Piece', 'ja', 'comic', 'Glénat', [['Eiichiro Oda', 'author'], ['Eiichiro Oda', 'illustrator']]],
        // --- DVD ---
        ['Le Voyage de Chihiro', 'ja', 'dvd', 'Disney', [['Hayao Miyazaki', 'director']]],
        ['Le Fabuleux Destin d\'Amélie Poulain', 'fr', 'dvd', 'Studio Canal', [['Jean-Pierre Jeunet', 'director']]],
        ['Intouchables', 'fr', 'dvd', 'Gaumont', [['Olivier Nakache', 'director'], ['Éric Toledano', 'director']]],
        ['Casablanca', 'en', 'dvd', 'Warner Home Video', [['Michael Curtiz', 'director']]],
        ['La Haine', 'fr', 'dvd', 'Studio Canal', [['Mathieu Kassovitz', 'director']]],
        ['Le Parrain', 'en', 'dvd', 'Paramount', [['Francis Ford Coppola', 'director']]],
        ['Parasite', 'ko', 'dvd', 'Metropolitan Filmexport', [['Bong Joon-ho', 'director']]],
        ['Cinema Paradiso', 'it', 'dvd', 'Pathé', [['Giuseppe Tornatore', 'director']]],
        ['Les Choristes', 'fr', 'dvd', 'Pathé', [['Christophe Barratier', 'director']]],
        ['Le Roi Lion', 'en', 'dvd', 'Disney', [['Roger Allers', 'director'], ['Rob Minkoff', 'director']]],
        ['WALL-E', 'en', 'dvd', 'Disney', [['Andrew Stanton', 'director']]],
        ['Les Chevaux de Dieu', 'fr', 'dvd', 'Pyramide Vidéo', [['Nabil Ayouch', 'director']]],
        ['Le Grand Bleu', 'fr', 'dvd', 'Gaumont', [['Luc Besson', 'director']]],
    ];

    private const ALT_PUBLISHERS = [
        'book' => ['Le Livre de Poche', 'Pocket', 'Folio', 'J\'ai lu', 'Points'],
        'comic' => [],
        'dvd' => ['Studio Canal', 'Gaumont', 'Warner Home Video'],
    ];

    private const STATES = ['Neuf', 'Bon état', 'Bon état', 'État correct', 'Usé'];

    public function getDependencies(): array
    {
        return [BaseFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $faker->seed(43);

        $sites = [
            $this->getReference('site_centre', Site::class),
            $this->getReference('site_nord', Site::class),
        ];

        $contributors = [];
        $isbnSeq = 0;
        $editionNo = 0;
        $copyNo = 0;

        foreach (self::WORKS as $index => [$title, $lang, $formatKey, $publisher, $people]) {
            $format = EditionFormat::from($formatKey);

            $work = (new Work())->setTitle($title)->setOriginalLanguage($lang);
            $manager->persist($work);

            // une œuvre sur trois a deux éditions
            $editionCount = $index % 3 === 0 ? 2 : 1;

            for ($e = 0; $e < $editionCount; $e++) {
                $editionNo++;
                $alternatives = self::ALT_PUBLISHERS[$formatKey];
                $editionPublisher = ($e === 0 || $alternatives === [])
                    ? $publisher
                    : $faker->randomElement($alternatives);

                $edition = (new Edition())
                    ->setWork($work)
                    ->setFormat($format)
                    ->setLanguage('fr')
                    ->setPublisher($editionPublisher)
                    ->setPublicationYear($faker->numberBetween(1995, 2023))
                    ->setIsbn($format === EditionFormat::Dvd ? null : $this->isbn13(++$isbnSeq));

                // quelques fiches importées depuis Open Library, incomplètes : à vérifier
                if ($editionNo % 11 === 0) {
                    $edition->setSource('open_library')
                        ->setNeedsReview(true)
                        ->setPublisher(null)
                        ->setPublicationYear(null);
                }
                $manager->persist($edition);

                foreach ($people as [$name, $roleKey]) {
                    if (!isset($contributors[$name])) {
                        $contributors[$name] = (new Contributor())->setName($name);
                        $manager->persist($contributors[$name]);
                    }
                    $link = (new EditionContributor())
                        ->setEdition($edition)
                        ->setContributor($contributors[$name])
                        ->setRole(ContributorRole::from($roleKey));
                    $manager->persist($link);
                }

                // exemplaires répartis sur les deux sites
                $copies = $format === EditionFormat::Dvd
                    ? $faker->numberBetween(1, 3)
                    : $faker->numberBetween(2, 5);

                for ($c = 0; $c < $copies; $c++) {
                    $copyNo++;
                    $status = CopyStatus::Available;
                    $state = $faker->randomElement(self::STATES);
                    if ($copyNo % 53 === 0) {
                        $status = CopyStatus::Damaged;
                        $state = 'Abîmé';
                    } elseif ($copyNo % 97 === 0) {
                        $status = CopyStatus::Lost;
                        $state = null;
                    }

                    $copy = (new Copy())
                        ->setEdition($edition)
                        ->setSite($faker->randomElement($sites))
                        ->setBarcode(sprintf('MED-%05d', $copyNo))
                        ->setStatus($status)
                        ->setPhysicalState($state)
                        ->setAcquiredAt(\DateTimeImmutable::createFromMutable(
                            $faker->dateTimeBetween('-8 years', '-1 month')
                        ));
                    $manager->persist($copy);
                }
            }
        }

        $manager->flush();
    }

    /** ISBN-13 fictif mais au format valide (clé de contrôle calculée). */
    private function isbn13(int $n): string
    {
        $digits = '9782' . sprintf('%08d', 10000000 + $n * 37);
        $sum = 0;
        foreach (str_split($digits) as $i => $d) {
            $sum += (int) $d * ($i % 2 === 0 ? 1 : 3);
        }

        return $digits . ((10 - $sum % 10) % 10);
    }
}