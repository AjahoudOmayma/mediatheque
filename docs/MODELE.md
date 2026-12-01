# Modèle de données

Le réseau compte deux médiathèques de quartier (environ 8 000 documents, 1 500 adhérents).
Le modèle sépare **ce qu'est un document** (œuvre, édition) de **l'objet physique** (exemplaire),
et **le compte de connexion** (utilisateur) du **profil d'emprunteur** (adhérent).

## Diagramme

```mermaid
erDiagram
    SITE ||--o{ COPY : holds
    WORK ||--o{ EDITION : has
    EDITION ||--o{ COPY : "physical copies"
    EDITION ||--o{ EDITION_CONTRIBUTOR : credits
    CONTRIBUTOR ||--o{ EDITION_CONTRIBUTOR : "credited as"
    SUBSCRIPTION_PLAN ||--o{ MEMBER : defines
    USER ||--o| MEMBER : is
    SITE |o--o{ USER : "works at"
    MEMBER ||--o{ LOAN : borrows
    COPY ||--o{ LOAN : "lent in"
    MEMBER ||--o{ RESERVATION : places
    EDITION ||--o{ RESERVATION : "waited for"
    COPY ||--o{ TRANSFER : moved
    RESERVATION |o--o{ TRANSFER : triggers
    MEMBER ||--o{ PENALTY : owes
    LOAN |o--o{ PENALTY : generates

    SITE {
        int id PK
        string name
        string address
        string city
    }
    WORK {
        int id PK
        string title
        string originalLanguage
        text description
    }
    EDITION {
        int id PK
        int work_id FK
        string isbn
        string title
        string publisher
        int publicationYear
        string format
        string language
        string coverUrl
        bool needsReview
        string source
    }
    CONTRIBUTOR {
        int id PK
        string name
    }
    EDITION_CONTRIBUTOR {
        int id PK
        int edition_id FK
        int contributor_id FK
        string role
    }
    COPY {
        int id PK
        int edition_id FK
        int site_id FK
        string barcode
        string status
        string physicalState
        date acquiredAt
    }
    USER {
        int id PK
        string email
        string password
        json roles
        string firstName
        string lastName
        int site_id FK
    }
    SUBSCRIPTION_PLAN {
        int id PK
        string name
        decimal price
        int maxLoans
        int loanDays
        int maxRenewals
        int renewalDays
        int maxReservations
        decimal finePerDay
    }
    MEMBER {
        int id PK
        int user_id FK
        int plan_id FK
        int homeSite_id FK
        string cardNumber
        string phone
        date subscriptionStart
        date subscriptionEnd
        string status
    }
    LOAN {
        int id PK
        int member_id FK
        int copy_id FK
        datetime loanedAt
        date dueAt
        datetime returnedAt
        int renewals
        int loanSite_id FK
        int returnSite_id FK
        int processedBy_id FK
    }
    RESERVATION {
        int id PK
        int member_id FK
        int edition_id FK
        int pickupSite_id FK
        int assignedCopy_id FK
        datetime createdAt
        string status
        datetime readyUntil
    }
    TRANSFER {
        int id PK
        int copy_id FK
        int fromSite_id FK
        int toSite_id FK
        int reservation_id FK
        string status
        datetime requestedAt
        datetime receivedAt
    }
    PENALTY {
        int id PK
        int member_id FK
        int loan_id FK
        int copy_id FK
        decimal amount
        string reason
        string status
        datetime createdAt
        datetime paidAt
    }
```

## Les trois niveaux du catalogue

| Niveau | Question | Exemple |
|---|---|---|
| `Work` (œuvre) | Quelle œuvre ? | *Les Misérables* |
| `Edition` | Quelle publication précise ? | Folio 2012, ISBN 978-… |
| `Copy` (exemplaire) | Quel objet sur quelle étagère ? | Code-barres MED-00123, site Centre |

## Statuts (énumérations PHP)

| Énumération | Valeurs |
|---|---|
| `CopyStatus` | available, on_loan, on_hold, in_transit, lost, damaged |
| `ContributorRole` | author, translator, illustrator, director |
| `EditionFormat` | book, comic, dvd |
| `MemberStatus` | active, suspended, expired |
| `ReservationStatus` | waiting, ready, fulfilled, cancelled, expired |
| `TransferStatus` | requested, in_transit, received, cancelled |
| `PenaltyReason` | late, lost, damaged |
| `PenaltyStatus` | due, paid, waived |

## Cycle de vie d'une réservation

1. L'adhérent réserve une **édition** (statut `waiting`). La file d'attente est l'ensemble
   des réservations `waiting` d'une édition, triées par date de création.
2. Quand un exemplaire est rendu, le premier de la file est servi.
   - Même site que le retrait : l'exemplaire passe en `on_hold`, la réservation en `ready`,
     avec une date limite de retrait.
   - Autre site : un `Transfer` est créé et l'exemplaire passe en `in_transit`.
     La réservation reste `waiting` jusqu'à l'arrivée.
3. À l'arrivée, le transfert passe en `received`, l'exemplaire en `on_hold`, la réservation en `ready`.
4. L'adhérent emprunte (`fulfilled`), ou le délai expire (`expired`) et le suivant est servi.

## Correspondance français / code

| Français | Classe |
|---|---|
| Site | `Site` |
| Œuvre | `Work` |
| Édition | `Edition` |
| Contributeur | `Contributor` |
| Rôle par édition | `EditionContributor` |
| Exemplaire | `Copy` |
| Utilisateur (compte) | `User` |
| Formule d'abonnement | `SubscriptionPlan` |
| Adhérent | `Member` |
| Prêt | `Loan` |
| Réservation | `Reservation` |
| Transfert | `Transfer` |
| Pénalité | `Penalty` |

Le code est en anglais ; la documentation et l'interface sont en français.