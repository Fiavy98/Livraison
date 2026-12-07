# Livraison — application PHP / SQLite

Application de suivi de livraison avec espaces client, gestionnaire, livreur et administrateur. Les données sont enregistrées en SQLite et chaque changement d’état est historisé.

## Installation et démarrage

Prérequis : PHP 7.4 ou supérieur (PHP 8.2 recommandé), extensions `pdo_sqlite`, `mbstring` et `json`, Composer. Python 3 est nécessaire uniquement pour les tests.

Depuis le dossier contenant `composer.json` :

```powershell
composer install
composer db:init
composer start
```

Ouvrir [http://localhost:8000](http://localhost:8000). Le dossier public du serveur est `public/`.

`composer db:init` crée les tables manquantes et ajoute les données de démonstration sans supprimer les données existantes. La base par défaut est `sql/app.sqlite`. Sauvegarder ce fichier avant toute manipulation manuelle de la base.

Pour utiliser une nouvelle base de démonstration distincte, dans PowerShell :

```powershell
$env:LIVRAISON_DB_PATH = Join-Path $env:TEMP 'livraison-demo.sqlite'
composer db:init
composer start
```

Garder la variable dans le terminal qui démarre le serveur. Choisir un nouveau nom de fichier pour obtenir une base neuve. Pour revenir à la configuration par défaut : `Remove-Item Env:LIVRAISON_DB_PATH`.

## Comptes de démonstration

Sur une **base neuve** initialisée avec `composer db:init`, tous ces comptes utilisent le mot de passe `Test1234` :

| Rôle | Adresse e-mail |
|---|---|
| Client | `client@test.mg` |
| Autre client | `client2@test.mg` |
| Gestionnaire | `gestionnaire@test.mg` |
| Livreur | `livreur@test.mg` |
| Administrateur | `admin@test.mg` |

L’initialisation conserve les comptes déjà présents, y compris leurs mots de passe. Ces identifiants ne réinitialisent donc pas une base existante. L’inscription publique crée uniquement des clients ; l’administrateur crée les comptes du personnel dans **Personnel**.

## Fonctionnalités réalisées

- Client : inscription, connexion, déconnexion, profil et mot de passe, création, recherche, filtres, pagination, détail et annulation des demandes en attente.
- Gestionnaire : tableau de bord, acceptation ou refus, affectation à un livreur actif, suivi des livraisons et historique, activation des livreurs.
- Livreur : tableau de bord personnel, missions affectées, progression contrôlée, confirmation avec destinataire et date de réception, échec motivé et historique.
- Administrateur : création et activation des gestionnaires et livreurs, consultation des indicateurs globaux.
- Accès contrôlés par rôle et propriétaire, formulaires protégés par jeton CSRF, mots de passe hachés, requêtes paramétrées et mises à jour métier transactionnelles.
- Un livreur ayant une mission en cours ne peut pas être désactivé. Les sessions d’un compte désactivé perdent leur accès dès la requête suivante.

## Vérification du projet

```powershell
composer validate --strict
composer audit
composer test
```

`composer test` lance `python tests/integration.py`. Le script initialise une base temporaire, démarre son propre serveur PHP sur un port disponible, vérifie les parcours HTTP et les données SQL, puis nettoie ses fichiers. Il ne modifie pas `sql/app.sqlite`. `php tests/smoke.php` lance également cette suite.

La suite couvre la syntaxe PHP, les quatre rôles, les protections d’accès, le CSRF, les validations, les filtres et la pagination, l’isolation des clients et livreurs, les transitions, les preuves, l’historique et le rollback après une erreur SQL provoquée. Résultat de la vérification finale : **437 vérifications réussies**. Le rendu a aussi été contrôlé dans Edge, sur fenêtre étroite et en grand écran.

Le mode local active le débogueur Tracy. Définir `APP_ENV=production` pour masquer les détails de débogage en déploiement ; les tests utilisent `APP_ENV=test`.

## Organisation du code et progression

- `app/controllers/` : traitements des espaces et validations métier.
- `app/middlewares/` : rôles, sessions et protection CSRF.
- `app/routes/` : routes publiques, client, gestion/livreur et administration.
- `app/services/` : transitions d’état et traitements partagés.
- `app/views/` : pages et composants communs ; `public/assets/` : styles et ressources.
- `sql/base.sql` et `sql/data.sql` : schéma et données de démonstration.
- `scripts/init-db.php` : initialisation reproductible ; `tests/integration.py` : vérifications automatisées.

Les étapes sont conservées dans des commits distincts pour rendre la progression visible :

```powershell
git log --oneline --graph --decorate
```

Le cahier des charges d’origine et la répartition du binôme sont conservés ci-dessous comme référence.

---

# Cahier des fonctionnalités — Application de livraison

**Technologies :** PHP avec FlightPHP, SQLite  
**Objectif :** développer une application web qui permet à un client de demander une livraison, à un gestionnaire de l'organiser et à un livreur d'effectuer puis de confirmer cette livraison.

---

## 1. Périmètre du projet

### 1.1 Acteurs

| Acteur | Rôle |
|---|---|
| Visiteur | Consulte la page d'accueil et peut créer un compte ou se connecter. |
| Client | Crée une demande de livraison, consulte ses demandes et suit leur état. |
| Gestionnaire | Consulte les demandes, les accepte ou les refuse et affecte un livreur. |
| Livreur | Consulte les livraisons qui lui sont affectées et met à jour leur avancement. |
| Administrateur | Gère les comptes du personnel et consulte les données globales. |


### 1.2 Scénario métier 

1. Le client crée un compte et se connecte.
2. Il saisit une demande : adresse de collecte, adresse de destination, coordonnées du destinataire et description du colis.
3. La demande est enregistrée avec l'état **En attente** et reçoit un numéro de suivi.
4. Le gestionnaire consulte les demandes en attente.
5. Il accepte ou refuse la demande. S'il l'accepte, il choisit un livreur.
6. Le livreur consulte ses livraisons affectées.
7. Il met à jour l'état au fur et à mesure : **Récupérée**, **En transit**, puis **Livrée** ou **Échec de livraison**.
8. Le client consulte le détail et l'historique de sa livraison.

### 1.3 États d'une livraison

| État | Signification | Qui peut effectuer l'action ? |
|---|---|---|
| `EN_ATTENTE` | La demande vient d'être envoyée. | Système |
| `ACCEPTEE` | Le gestionnaire a accepté la demande. | Gestionnaire |
| `REFUSEE` | Le gestionnaire a refusé la demande. | Gestionnaire |
| `AFFECTEE` | Un livreur a été choisi. | Gestionnaire |
| `RECUPEREE` | Le colis a été récupéré. | Livreur affecté |
| `EN_TRANSIT` | Le colis est en cours d'acheminement. | Livreur affecté |
| `LIVREE` | La livraison est terminée avec succès. | Livreur affecté |
| `ECHEC` | La livraison n'a pas pu être effectuée. | Livreur affecté |

**Règle :** une livraison ne doit pas passer directement de `EN_ATTENTE` à `LIVREE`. Le serveur vérifie chaque transition autorisée. Une livraison refusée ou terminée ne peut plus être modifiée comme une livraison active.

---

## 2. Répartition du travail

- **Membre 1 : espace client et demandes de livraison.**
- **Membre 2 : gestion opérationnelle et exécution des livraisons.**
  

# 3. Membre 1 — Espace client et demandes

## 3.1 Fonctionnalités

1. Inscription d'un client.
2. Connexion et déconnexion.
3. Consultation et modification de son profil.
4. Création d'une demande de livraison.
5. Consultation de la liste de ses demandes.
6. Consultation du détail d'une demande et de son état.
7. Annulation d'une demande uniquement tant qu'elle est `EN_ATTENTE`.
8. Consultation de l'historique des changements d'état de ses livraisons.

Le client ne choisit pas lui-même le livreur. Il ne peut consulter que ses propres demandes.

## 3.2 Pages à créer

| Page / vue | Route indicative | Description |
|---|---|---|
| Accueil public | `GET /` | Présentation du service et accès à la connexion/inscription. |
| Inscription | `GET /inscription` | Formulaire de création de compte. |
| Connexion | `GET /connexion` | Formulaire de connexion. |
| Mon tableau de bord | `GET /client` | Résumé des demandes du client et de leurs états. |
| Mon profil | `GET /client/profil` | Affichage et modification des informations personnelles. |
| Nouvelle livraison | `GET /client/livraisons/nouvelle` | Formulaire de demande de livraison. |
| Mes livraisons | `GET /client/livraisons` | Liste paginée des demandes du client, avec filtres par état. |
| Détail d'une livraison | `GET /client/livraisons/@id` | Informations, numéro de suivi et historique de la demande. |

Les routes qui enregistrent ou modifient des données utilisent `POST` (ou une méthode HTTP adaptée). Les routes ci-dessus indiquent principalement les pages à prévoir dans le squelette.

## 3.3 Règles métier

- L'adresse e-mail doit être unique.
- Le mot de passe est stocké sous forme de hash, jamais en clair.
- Le client connecté ne peut créer une demande qu'en son propre nom.
- Le serveur vérifie les champs obligatoires, les formats et la cohérence des données.
- Une demande reçoit un numéro de suivi unique généré par le serveur.
- Le client ne peut pas modifier une demande déjà acceptée.
- Le client peut annuler uniquement une demande encore `EN_ATTENTE`.
- Le client ne peut jamais modifier lui-même l'état de livraison.
- Le client ne peut afficher que ses propres demandes, même s'il remplace l'identifiant dans l'URL.

## 3.4 Tables prises en charge par le membre 1

| Table | Champs principaux | Utilité |
|---|---|---|
| `utilisateurs` | `id`, `name`, `email`, `password_hash`, `phone`, `role`, `created_at`, `updated_at` | Comptes clients, gestionnaires, livreurs et administrateurs. Le membre 1 crée la structure et les fonctions d'authentification ; les rôles du personnel peuvent être initialisés par des données de test. |
| `demandes_livraison` | `id`, `tracking_code`, `client_id`, `pickup_address`, `destination_address`, `recipient_name`, `recipient_phone`, `package_description`, `weight`, `status`, `created_at`, `updated_at` | Demandes de livraison créées par les clients. Le membre 1 possède la création et la consultation des demandes. |

**Clés et relations :**
- `demandes_livraison.client_id` référence `utilisateurs.id`.
- `utilisateurs.email` est unique.
- `demandes_livraison.tracking_code` est unique.

**Pour éviter les conflits :** le membre 1 définit la structure initiale de `demandes_livraison`. Le membre 2 ne modifie pas cette table directement sans accord ; il utilise les identifiants des demandes et ajoute ses propres tables opérationnelles.

---

# 4. Membre 2 — Gestion opérationnelle et livreurs

## 4.1 Fonctionnalités

1. Connexion des comptes gestionnaire et livreur.
2. Tableau de bord du gestionnaire : demandes en attente, livraisons en cours et livraisons terminées.
3. Consultation et filtrage de toutes les demandes.
4. Consultation du détail d'une demande.
5. Acceptation ou refus d'une demande.
6. Affectation d'un livreur à une demande acceptée.
7. Consultation par le livreur de ses livraisons affectées.
8. Mise à jour de l'avancement d'une livraison.
9. Enregistrement du résultat final : livrée ou échec, avec un motif en cas d'échec.
10. Consultation de l'historique opérationnel d'une livraison.
11. Gestion simple des comptes livreurs (activation/désactivation), si le temps le permet.

Le membre 2 utilise les comptes présents dans `utilisateurs`. Il ne développe pas un deuxième système d'inscription ou d'authentification.

## 4.2 Pages à créer dans le squelette FlightPHP

| Page / vue | Route indicative | Description |
|---|---|---|
| Tableau de bord gestionnaire | `GET /gestion` | Indicateurs et raccourcis vers les demandes à traiter. |
| Demandes à traiter | `GET /gestion/demandes` | Liste des demandes, recherche et filtres par état. |
| Détail d'une demande | `GET /gestion/demandes/@id` | Coordonnées, colis, état et actions possibles. |
| Affecter un livreur | `GET /gestion/demandes/@id/affecter` | Formulaire de sélection d'un livreur disponible. |
| Livraisons opérationnelles | `GET /gestion/livraisons` | Liste des livraisons acceptées, affectées ou en cours. |
| Mes missions (livreur) | `GET /livreur/missions` | Liste des livraisons affectées au livreur connecté. |
| Détail d'une mission | `GET /livreur/missions/@id` | Adresse, destinataire, informations du colis et progression. |
| Mettre à jour une mission | `GET /livreur/missions/@id/maj` | Formulaire de changement d'état et de saisie d'un motif. |
| Gestion des livreurs | `GET /gestion/livreurs` | Liste et activation/désactivation des comptes livreurs (optionnel). |

Les actions d'acceptation, de refus, d'affectation et de mise à jour sont des routes d'écriture en `POST`, pas des pages accessibles par simple lien `GET`.

## 4.3 Règles métier

- Seul un gestionnaire peut accepter ou refuser une demande.
- Une demande ne peut être affectée qu'après son acceptation.
- Une demande ne peut avoir qu'un livreur actif affecté à la fois dans cette version du projet.
- Seul le livreur affecté peut mettre à jour l'état de sa mission.
- Le livreur ne peut pas modifier les adresses ou les informations du client.
- Le passage à `LIVREE` exige au minimum le nom de la personne ayant reçu le colis et la date/heure de remise.
- Le passage à `ECHEC` exige un motif.
- Chaque changement d'état est enregistré dans l'historique.
- Les autorisations sont vérifiées côté serveur sur chaque route, pas uniquement en masquant les boutons.
- Une mission appartenant à un autre livreur doit être inaccessible, même si son identifiant est deviné.

## 4.4 Tables prises en charge par le membre 2

| Table | Champs principaux | Utilité |
|---|---|---|
| `affectations_livraison` | `id`, `delivery_request_id`, `courier_id`, `assigned_by`, `assigned_at`, `is_active` | Affectation d'une demande à un livreur. |
| `historique_etats_livraison` | `id`, `delivery_request_id`, `old_status`, `new_status`, `changed_by`, `note`, `created_at` | Historique de chaque changement d'état. |
| `resultats_livraison` | `id`, `delivery_request_id`, `received_by_name`, `failure_reason`, `delivered_at`, `created_at` | Informations minimales confirmant une livraison ou expliquant un échec. |

**Clés et relations :**
- `affectations_livraison.delivery_request_id` référence `demandes_livraison.id`.
- `affectations_livraison.courier_id` et `assigned_by` référencent `utilisateurs.id`.
- `historique_etats_livraison.delivery_request_id` référence `demandes_livraison.id`.
- `historique_etats_livraison.changed_by` référence `utilisateurs.id`.
- `resultats_livraison.delivery_request_id` référence `demandes_livraison.id`.

Le membre 2 est propriétaire de ces trois tables. Il est responsable des opérations d'affectation, d'historique et de confirmation.

---

# 5. Contrat commun entre les deux membres

Cette partie doit être validée **avant de commencer le développement**, pour éviter les conflits d'intégration.

## 5.1 Éléments communs

| Élément | Décision commune |
|---|---|
| Langage et framework | PHP + FlightPHP |
| Base de données | Un seul fichier SQLite partagé |
| Authentification | Un seul système basé sur la table `utilisateurs`, développé par le membre 1 |
| Rôles | `CLIENT`, `GESTIONNAIRE`, `LIVREUR`, `ADMIN` |
| Identifiant d'une demande | `demandes_livraison.id` |
| États | Utiliser exactement les valeurs listées dans la section 1.3 |
| Connexion à la base | Un fichier commun de configuration/connexion, validé ensemble |
| Gabarit visuel | Un layout commun ; chaque membre fournit le contenu de ses pages |
| Messages | Format commun pour les messages de succès et d'erreur |

## 5.2 Répartition de la propriété des fichiers

Exemple d'organisation à adapter au squelette FlightPHP déjà installé :

```text
app/
├── config/
│   ├── config.php
│   └── services.php                 # Commun : connexion SQLite
├── controllers/
│   ├── ControleurAuthentification.php           # Membre 1
│   ├── ControleurClient.php         # Membre 1
│   ├── ControleurDemandeLivraison.php# Membre 1
│   ├── ControleurGestion.php     # Membre 2
│   └── ControleurLivreur.php        # Membre 2
├── models/
│   ├── Utilisateur.php                     # Membre 1
│   ├── DemandeLivraison.php          # Membre 1
│   ├── AffectationLivraison.php       # Membre 2
│   ├── HistoriqueEtatLivraison.php    # Membre 2
│   └── ResultatLivraison.php            # Membre 2
├── views/
│   ├── layouts/                     # Commun : structure générale
│   ├── authentification/             # Membre 1
│   ├── client/                      # Membre 1
│   ├── gestion/                      # Membre 2
│   └── livreur/                      # Membre 2
└── routes/
    ├── client.php                   # Membre 1
    ├── gestion.php               # Membre 2
    └── publiques.php

sql/
└── app.sqlite                       # Base commune

public/
└── assets/
    ├── css/
    └── js/
```

Si le squelette FlightPHP utilise une autre organisation, gardez les mêmes responsabilités et adaptez seulement les chemins.

## 5.3 Règles d'intégration

1. Le membre 1 crée la table `utilisateurs` et fournit une méthode commune permettant de récupérer l'utilisateur connecté.
2. Le membre 1 crée `demandes_livraison` et communique au membre 2 les noms exacts des colonnes et les valeurs des états.
3. Le membre 2 ne recrée ni `utilisateurs` ni `demandes_livraison`.
4. Le membre 2 crée uniquement ses trois tables opérationnelles et leurs modèles/contrôleurs.
5. Les deux membres n'écrivent pas dans le même contrôleur ou le même fichier de routes.
6. Les noms de routes et les noms des vues sont annoncés avant leur intégration.
7. Toute modification d'une table ou d'un état partagé doit être discutée avant d'être appliquée.
8. Les migrations ou scripts SQL de chaque membre doivent pouvoir être exécutés sans supprimer les tables de l'autre.

---

# 6. Pages à mettre dans le squelette avant le développement

Voici la liste de référence pour construire d'abord le squelette des écrans. Les pages marquées « optionnel » peuvent être retirées si le temps manque.

## Pages publiques et client

- [x] Accueil public
- [x] Inscription
- [x] Connexion
- [x] Tableau de bord client
- [x] Profil client
- [x] Nouvelle demande de livraison
- [x] Liste de mes livraisons
- [x] Détail d'une livraison

## Pages gestionnaire

- [x] Tableau de bord gestionnaire
- [x] Liste des demandes à traiter
- [x] Détail d'une demande
- [x] Affectation d'un livreur
- [x] Liste des livraisons opérationnelles
- [x] Liste des livreurs *(optionnel)*

## Pages livreur

- [x] Mes missions
- [x] Détail d'une mission
- [x] Mise à jour de l'état d'une mission

## Pages transversales

- [x] Page 403 — accès interdit
- [x] Page 404 — page introuvable
- [x] Page 500 — erreur interne
- [x] Layout général et menu adapté au rôle
- [x] État « liste vide »
- [x] Messages de succès et d'erreur

---
