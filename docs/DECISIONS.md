# Journal des décisions

Chaque décision indique le contexte, le choix retenu et la raison.

## 2026-11-30

**D1. Choix du sujet 4 (médiathèques).**
Délai de trois jours. Le sujet a des règles métier claires et testables, une API externe
sans clé (Open Library) et peu de problèmes de concurrence, contrairement à la billetterie
(une place vendue une seule fois) ou au covoiturage (places par portion de trajet).

**D2. Tout l'environnement tourne dans Docker (PHP-FPM, nginx, MySQL 8).**
Aucune installation locale de PHP ou MySQL. L'installation est reproductible avec
`docker compose up`, ce qui répond au niveau 5.

**D3. Trois niveaux : œuvre, édition, exemplaire.**
L'œuvre est le titre en tant qu'idée, l'édition une publication précise (ISBN, éditeur),
l'exemplaire l'objet physique sur un site. Cela permet de regrouper les éditions dans le
catalogue et de faire des statistiques par œuvre.

**D4. Deux éditions d'un même roman partagent la même œuvre.**
Réponse à la première question de l'énoncé : oui, elles pointent vers un même `Work`.

**D5. Auteurs multiples, traducteurs, illustrateurs : table `Contributor` et table de liaison avec rôle.**
Un champ texte ne permet ni plusieurs personnes, ni un rôle par personne, ni la recherche
par auteur. Une même personne peut avoir un rôle différent selon l'édition.

**D6. La réservation porte sur l'édition, pas sur l'œuvre ni sur un exemplaire.**
L'adhérent attend un livre précis ; n'importe quel exemplaire de cette édition convient.
Cela rend la file d'attente simple (réservations en attente triées par date).

**D7. Un document disponible sur l'autre site peut être réservé ; un `Transfer` le déplace.**
L'adhérent choisit son site de retrait. Un transfert garde la trace du déplacement.

**D8. Durée de mise de côté : 5 jours à partir de l'arrivée sur le site de retrait.**
Passé ce délai, la réservation expire et le suivant de la file est servi.

**D9. Une réservation reste `waiting` pendant le transit de l'exemplaire.**
Elle passe `ready` à l'arrivée, et le délai de 5 jours démarre à ce moment. L'exemplaire
attribué indique que le transfert est en cours. Alternative écartée : un statut
supplémentaire `assigned`, plus explicite mais un statut de plus à gérer.

**D10. Import Open Library : ne jamais écraser une donnée du catalogue.**
Les champs absents restent vides et la fiche est marquée `needsReview` pour le bibliothécaire.

**D11. `User` et `Member` sont séparés.**
Un bibliothécaire ou un administrateur est un `User` sans `Member`. Les données de connexion
sont séparées des données d'emprunt. Rôles prévus : `ROLE_MEMBER`, `ROLE_LIBRARIAN`, `ROLE_ADMIN`,
avec une hiérarchie (un administrateur peut tout ce que fait un bibliothécaire).

**D12. Le paiement de l'abonnement n'est pas modélisé.**
L'énoncé ne le demande pas. Hypothèse : l'abonnement est payé au guichet, et le bibliothécaire
enregistre la formule et la période. Un adhérent expiré reste en base (statut `expired`) pour
conserver l'historique de ses prêts et les statistiques.

**D13. Une seule table `Penalty` pour retard, perte et dégât, avec montant figé.**
Le montant est enregistré au moment du retour : un changement de tarif ne modifie pas l'historique.

**D14. Statuts et rôles sous forme d'énumérations PHP.**
Cela interdit les valeurs invalides et rend le code plus lisible.

**D15. Le champ « état » de l'exemplaire s'appelle `physicalState`.**
`condition` est un mot réservé de MySQL.

**D16. Volume attendu : environ 8 000 documents.**
Catalogue paginé, recherche en SQL et statistiques calculées par des requêtes SQL
(`COUNT`, `GROUP BY`), pas en bouclant en PHP.

## 2026-12-01

**D17. Données de démonstration : scénarios cohérents plutôt qu'aléatoires.**
Trois classes de fixtures (sites, formules et comptes ; catalogue de 53 œuvres réelles ;
prêts, réservations, transferts, pénalités). Graine fixe pour obtenir les mêmes données à chaque
chargement. Les statuts des exemplaires correspondent aux prêts et réservations associés.
Les limites des formules sont respectées. Comptes de démonstration : mot de passe `password`.

**D18. EasyAdmin pour le back-office.**
Il évite d'écrire à la main les écrans de gestion. Ces écrans modifient les données brutes
sans appliquer les règles métier ; les règles seront dans des services testés (niveau 2).
La création de comptes n'est pas proposée dans l'administration : les mots de passe passeront
par l'inscription (niveau 3).

**D19. Montants sans devise.**
L'énoncé ne précise pas la devise. Les prix et amendes sont des décimaux sans unité.

## 2026-12-01 (règles métier)

**D20. Conditions d'un emprunt.**
Adhérent actif avec abonnement non terminé, exemplaire disponible, et nombre de prêts en
cours inférieur au maximum de sa formule. La date de retour est calculée à partir de la durée
de prêt de la formule. Les prêts rendus ne comptent pas dans la limite. Un abonnement qui se
termine le jour même permet encore d'emprunter.

**D21. Retour d'un exemplaire.**
Un exemplaire peut être rendu sur n'importe quel site : il appartient alors au site où il a
été rendu, ce qui évite un transfert vide. Un retour le jour de l'échéance n'est pas un retard.

**D22. Pénalité de retard.**
Montant = jours de retard × amende par jour de la formule de l'adhérent, calculé et figé au
moment du retour. Le calcul se fait en jours calendaires, sans tenir compte de l'heure.

**D23. File d'attente.**
Elle est servie par ordre de création (puis par identifiant), à chaque nouvelle réservation et à
chaque retour. Toutes les réservations d'une édition se disputent les mêmes exemplaires : dès qu'il
n'y en a plus de disponible, le service s'arrête.

**D24. Réserver un document disponible est autorisé.**
S'il est sur le site de retrait, il est mis de côté immédiatement. S'il est sur l'autre site, un
transfert est créé (statut « en transit » dès l'attribution) et la réservation reste en attente
jusqu'à l'arrivée de l'exemplaire (voir D9).

**D25. Délai de retrait de 5 jours.**
Il court à partir du moment où l'exemplaire est prêt (mise de côté, ou arrivée du transfert). Une
réservation dont le délai est dépassé expire (`expireOverdue`), l'exemplaire est libéré et le suivant
de la file est servi.

**D26. Limites de réservation.**
Une seule réservation active par adhérent et par édition, et au plus le nombre de réservations de
sa formule. Les réservations terminées (honorées, annulées, expirées) ne comptent pas.

**D27. Annulation.**
Annuler une réservation prête libère l'exemplaire pour le suivant. Annuler pendant le transit n'arrête
pas l'exemplaire : à son arrivée il redevient disponible, et la file est servie.

**D28. Exemplaire mis de côté.**
Seul l'adhérent qui l'a réservé peut l'emprunter, tant que son délai n'est pas dépassé. Son emprunt
fait passer la réservation à « honorée ».

**D29. Prolongation.**
Une seule prolongation par prêt, d'une durée égale à la durée initiale de la formule.
Refusée si une réservation attend l'édition au moment de la demande.

**D30. Exemplaire perdu ou abîmé.**
Le prêt est clôturé (date de retour = date de déclaration), l'exemplaire passe en `lost`
ou `damaged`, et une pénalité est créée au nom de l'adhérent.
Un exemplaire `lost` ou `damaged` n'est plus empruntable.

**D31. Prix de remplacement.**
L'entité Edition ne porte pas de prix de remplacement distinct (pas de migration à ce stade).
Le montant de la pénalité perte/dommage est donc forfaitaire : 25,00 €.



## 2026-12-02 (Finalisation)

**D32. Récapitulatif des "Questions à trancher".**
Ce journal répond aux questions de l'énoncé aux entrées suivantes :
- *Deux éditions d'un même roman sont-elles la même œuvre ?* -> Oui, voir **D3** et **D4**.
- *Un adhérent peut-il réserver un document disponible uniquement dans l'autre site ?* -> Oui, voir **D7** et **D24**.
- *Combien de temps un document réservé reste-t-il mis de côté une fois revenu ?* -> 5 jours, voir **D8** et **D25**.
- *Comment représenter les auteurs multiples, les traducteurs, les illustrateurs ?* -> Table de liaison avec rôles, voir **D5**.
- *Que faire quand Open Library renvoie des données incomplètes ou différentes de celles du catalogue ?* -> Marquage `needsReview` sans écrasement, voir **D10**.

**D33. Choix de l'implémentation de la sécurité.**
Utilisation du composant `symfony/security-bundle` natif de Symfony, avec un `form_login` classique. L'entité `User` (compte de connexion) est séparée de `Member` (profil d'emprunteur). Le rôle `ROLE_USER` est attribué par défaut à tous les comptes, et les rôles spécifiques (`ROLE_MEMBER`, `ROLE_LIBRARIAN`, `ROLE_ADMIN`) sont attribués explicitement via les fixtures.  


