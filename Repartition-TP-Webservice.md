# Répartition du TP Webservice — 3 heures

| Membre | Identifiant | Responsabilité |
|---|---|---|
| EddyProsper | ETU004095 | Modèle partagé, API v1 et validation |
| Tsinjo99 | ETU004373 | API v2, dépréciation et documentation |

## D’abord : se mettre d’accord — 15 minutes ensemble

- Vérifier le lancement de Livraison et travailler sur une base de démonstration distincte.
- Créer la branche d’intégration `etape-1-webservice` et le tag `v0`, sans écraser un tag existant.
- Créer chacun une branche de travail depuis cette même base.
- Choisir la ressource `livraisons` : `/api/v1/livraisons` et `/api/v2/livraisons`.
- Fixer ensemble les champs JSON, les statuts, les droits et les signatures du modèle avant de coder.
- Le projet ne possède pas de montant : faire confirmer l’adaptation de ce changement imposé par le professeur. Ne pas inventer un montant.

## Eddy — parties 1 à 5

- Extraire un modèle commun aux pages HTML et aux deux versions de l’API.
- Prévoir `lister`, `trouver`, `creer`, `modifier`, `supprimer`, `valider` et `compter`.
- Prévoir dès le départ les paramètres facultatifs de filtre et pagination, sans modifier les appels existants.
- Réaliser les lectures et écritures de la v1 : GET, POST, PUT et DELETE.
- Gérer les codes HTTP, les erreurs JSON et l’en-tête Location après création.
- Partager la validation entre formulaire web et API.
- Conserver les protections métier : rôle, propriétaire, historique et corbeille. Les erreurs API doivent rester en JSON.
- Écrire les six cas de `tests/v1.sh` et conserver les réponses de référence avant l’intégration de la v2.

Fichiers principaux : modèle, contrôleur et présentateur v1, `api/Reponse.php`, adaptation du contrôleur web et `tests/v1.sh`.

## Tsinjo — parties 6 à 9

- Faire le classement des changements compatibles ou cassants, puis le relire ensemble.
- Préparer le contrôleur et le présentateur v2 en utilisant le contrat du modèle commun.
- Ajouter l’enveloppe `data`/`meta`, le renommage de date, la pagination, le filtre et les erreurs détaillées.
- Appliquer le changement monétaire uniquement selon l’adaptation convenue avec le professeur.
- Ajouter la dépréciation sur la v1 uniquement : Deprecation, Sunset et Link.
- Écrire `tests/v2.sh` et préparer `docs/API.md` avec exemples curl et conseil de migration.

Fichiers principaux : `api/v2/`, `api/DeprecationMiddleware.php`, `tests/v2.sh` et `docs/API.md`.

## Planning

| Temps écoulé | Eddy | Tsinjo |
|---|---|---|
| 0–15 min | Préparation et contrat commun, ensemble | Préparation et contrat commun, ensemble |
| 15–60 min | Modèle partagé, lectures v1 et erreurs | Exercice 6, présentateur v2 et brouillon de documentation |
| 60–115 min | Écritures v1, validation et références v1 | Contrôleur v2, pagination, filtre et tests v2 |
| 115–145 min | Relecture v2 et intégration des routes | Dépréciation et documentation finalisée |
| 145–180 min | Fusion, tests croisés et suivi, ensemble | Fusion, tests croisés et suivi, ensemble |

## Éviter les conflits

- Eddy gère le fichier partagé `api/routes.php` et son chargement. Tsinjo lui transmet les routes v2 et le middleware à intégrer.
- Eddy gère le modèle commun. Toute nouvelle méthode nécessaire à la v2 est convenue ensemble.
- Chacun modifie ses contrôleurs et présentateurs de version.
- Comparer les corps des réponses v1 sur des données de test identiques avant et après la v2. Réinitialiser uniquement la base temporaire pour rejouer les écritures.
- Faire un commit clair par partie terminée, après vérification.

## À terminer ensemble

- Vérifier les pages HTML et les deux versions de l’API.
- Vérifier les réponses 200, 201, 204 sans corps, 400, 404 et 405, ainsi que les erreurs internes en JSON.
- Vérifier une liste vide et une version inconnue, par exemple `/api/v9/livraisons`.
- Vérifier que la v1 reste identique et que la dépréciation ne touche pas la v2.
- Remplir les preuves réelles, les temps et l’usage de l’IA dans `Suivi-TP-Webservice.md`.
- Poser le tag `v1.0-api` une fois les vérifications réussies.
- Garder la partie 10 facultative pour la fin, si le temps le permet.

Ce fichier décrit le travail prévu. Il ne déclare aucune fonctionnalité terminée. Aucun commit ni push effectué pour cette répartition.
