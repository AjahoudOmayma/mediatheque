# Gestion d'un réseau de médiathèques

Projet Symfony 7.4 / MySQL, réalisé dans le cadre du sujet 4.

## Présentation

Ce projet modélise et gère le fonctionnement d'un réseau de deux médiathèques de quartier : gestion du catalogue, des adhérents, des prêts, des retours, des réservations avec file d'attente, des transferts d'exemplaires entre sites et des pénalités.

L'intégralité de l'environnement de développement (PHP, Nginx, MySQL) repose sur un conteneur Docker. Aucune dépendance (PHP, MySQL, Composer) n'a été installée directement sur la machine hôte, garantissant ainsi une isolation totale et une installation reproductible.

## Niveaux atteints

- Niveau 1 — Modéliser : Modèle de données complet (Œuvre, Édition, Exemplaire), migrations, données de démonstration réalistes et back-office complet avec EasyAdmin pour gérer les entités.
- Niveau 2 — Faire respecter les règles : Règles métier isolées dans des services (LoanService, ReservationService). Gestion de la file d'attente des réservations, des transferts inter-sites, des pénalités de retard, des prolongations et des déclarations de perte/dommage. Le tout est couvert par 49 tests PHPUnit (110 assertions).
- Niveau 3 — En faire un produit (partiel) : 
  - Comptes et rôles (ROLE_ADMIN, ROLE_LIBRARIAN, ROLE_MEMBER) avec authentification (form_login).
  - Espace adhérent (consultation des prêts en cours, retards et réservations).
  - Tableau de bord des statistiques (Top 10 des emprunts, taux de rotation, documents jamais empruntés).
- Niveaux 4 & 5 : Non atteints (faute de temps, priorités données aux tests et à la solidité des fondations).

## Environnement technique

- PHP 8.3
- Symfony 7.4
- MySQL 8
- Docker / Docker Compose (PHP-FPM, Nginx, MySQL)

## Lancer le projet

1. Démarrer les conteneurs Docker :
   docker compose up -d

2. Appliquer les migrations (création du schéma) :
   docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction

3. Charger les données de démonstration (fixtures) :
   docker compose exec -T php php bin/console doctrine:fixtures:load --no-interaction

4. Accéder à l'application : http://localhost:8080

## Comptes de démonstration

Le mot de passe pour tous les comptes est : password

- Administrateur : admin@mediatheque.test
- Bibliothécaire : biblio.centre@mediatheque.test
- Adhérent : adherent7@example.test

## Tests automatisés

Pour lancer la suite de tests (49 tests, 110 assertions) :
docker compose exec -T php php vendor/bin/phpunit

## Structure du projet

- src/Entity/ : Entités Doctrine (Work, Edition, Copy, Member, Loan, Reservation, etc.).
- src/Service/ : Logique métier (LoanService, ReservationService).
- src/Controller/ : Contrôleurs publics (Stats, MemberArea, Security).
- src/Controller/Admin/ : Back-office EasyAdmin.
- tests/ : Tests unitaires et d'intégration.
- docs/ : Modèle de données (MODELE.md) et journal des décisions (DECISIONS.md).