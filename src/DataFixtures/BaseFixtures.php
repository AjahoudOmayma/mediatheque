<?php

namespace App\DataFixtures;

use App\Entity\Member;
use App\Entity\Site;
use App\Entity\SubscriptionPlan;
use App\Entity\User;
use App\Enum\MemberStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class BaseFixtures extends Fixture
{
    public const PASSWORD = 'password';
    public const MEMBER_COUNT = 60;

    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $faker->seed(42);
        $today = new \DateTimeImmutable('today');

        // --- Sites ---
        $sitesData = [
            'centre' => ['Médiathèque Centre', '12 avenue de la République', 'Centre-ville'],
            'nord' => ['Médiathèque Nord', '5 rue des Jardins', 'Quartier Nord'],
        ];
        $sites = [];
        foreach ($sitesData as $key => [$name, $address, $city]) {
            $site = (new Site())->setName($name)->setAddress($address)->setCity($city);
            $manager->persist($site);
            $this->addReference('site_' . $key, $site);
            $sites[$key] = $site;
        }

        // --- Formules d'abonnement ---
        $plansData = [
            // nom, prix, max prêts, jours de prêt, max prolongations, jours de prolongation, max réservations, amende/jour
            ['Découverte', '10.00', 2, 14, 0, 7, 1, '0.50'],
            ['Standard', '25.00', 4, 21, 1, 14, 3, '0.50'],
            ['Premium', '40.00', 8, 28, 2, 14, 5, '0.25'],
        ];
        $plans = [];
        foreach ($plansData as $index => [$name, $price, $maxLoans, $loanDays, $maxRenewals, $renewalDays, $maxReservations, $fine]) {
            $plan = (new SubscriptionPlan())
                ->setName($name)
                ->setPrice($price)
                ->setMaxLoans($maxLoans)
                ->setLoanDays($loanDays)
                ->setMaxRenewals($maxRenewals)
                ->setRenewalDays($renewalDays)
                ->setMaxReservations($maxReservations)
                ->setFinePerDay($fine);
            $manager->persist($plan);
            $this->addReference('plan_' . $index, $plan);
            $plans[$index] = $plan;
        }

        // --- Administrateur et bibliothécaires ---
        $admin = $this->makeUser('admin@mediatheque.test', 'Admin', 'Réseau', ['ROLE_ADMIN'], null);
        $manager->persist($admin);

        foreach ($sites as $key => $site) {
            $librarian = $this->makeUser(
                sprintf('biblio.%s@mediatheque.test', $key),
                $faker->firstName(),
                $faker->lastName(),
                ['ROLE_LIBRARIAN'],
                $site
            );
            $manager->persist($librarian);
            $this->addReference('librarian_' . $key, $librarian);
        }

        // --- Adhérents ---
        for ($i = 1; $i <= self::MEMBER_COUNT; $i++) {
            $user = $this->makeUser(
                sprintf('adherent%d@example.test', $i),
                $faker->firstName(),
                $faker->lastName(),
                ['ROLE_MEMBER'],
                null
            );
            $manager->persist($user);

            // Répartition des formules : 30 % Découverte, 50 % Standard, 20 % Premium
            $mod = $i % 10;
            $planIndex = $mod < 3 ? 0 : ($mod < 8 ? 1 : 2);

            if ($i <= 4) {
                // abonnement expiré
                $start = $today->modify('-14 months');
                $status = MemberStatus::Expired;
            } elseif ($i <= 6) {
                // adhérent suspendu
                $start = $today->modify('-3 months');
                $status = MemberStatus::Suspended;
            } else {
                $start = $today->modify('-' . $faker->numberBetween(1, 10) . ' months');
                $status = MemberStatus::Active;
            }

            $member = (new Member())
                ->setUser($user)
                ->setPlan($plans[$planIndex])
                ->setHomeSite($i % 2 === 0 ? $sites['centre'] : $sites['nord'])
                ->setCardNumber(sprintf('CARTE-%04d', $i))
                ->setPhone($faker->phoneNumber())
                ->setSubscriptionStart($start)
                ->setSubscriptionEnd($start->modify('+1 year'))
                ->setStatus($status);
            $manager->persist($member);
            $this->addReference('member_' . $i, $member);
        }

        $manager->flush();
    }

    private function makeUser(string $email, string $firstName, string $lastName, array $roles, ?Site $site): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setRoles($roles)
            ->setSite($site);
        $user->setPassword($this->hasher->hashPassword($user, self::PASSWORD));

        return $user;
    }
}