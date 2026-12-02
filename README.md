# Gestion d'un réseau de médiathèques

Projet Symfony 7.4 / MySQL.

## Niveaux atteints
- **Niveau 1** : Modèle de données complet (Œuvre, Édition, Exemplaire), migrations, données de démonstration réalistes, back-office complet avec EasyAdmin.
- **Niveau 2** : Règles métier dans des services (`LoanService`, `ReservationService`), file d'attente des réservations, transferts inter-sites, pénalités, prolongations. Couvert par 49 tests PHPUnit.
- **Niveau 3 (partiel)** : Rôles et back-office, catalogue public (contrôleurs prêts), tableau de bord des statistiques.
- **Niveaux 4 & 5** : Non atteints (faute de temps).

## Lancer le projet
1. `docker compose up -d`
2. `docker compose exec php php bin/console doctrine:migrations:migrate`
3. `docker compose exec php php bin/console doctrine:fixtures:load`
4. Accéder à `http://localhost:8080`

**Comptes de démonstration** (mot de passe : `password`) :
- Admin : `admin@mediatheque.test`
- Bibliothécaire : `biblio.centre@mediatheque.test`