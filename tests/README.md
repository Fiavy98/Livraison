# Vérification des API Livraison

## Contrat adapté à Livraison

- La v1 garde les noms et valeurs bruts de la table `demandes_livraison`.
- La v2 enveloppe les listes dans `data` et `meta`, accepte `page`, `limite` et `etat`, et renomme `date_creation` en `cree_le`.
- La table ne contient pas de champ monétaire : la transformation de `montant` décrite dans le TP générique ne s’applique pas.
- Le champ `etat` est en lecture seule dans les opérations génériques ; les changements d’état restent soumis au service métier dédié.

Lancez l’application sur `http://localhost:8000`, puis fournissez à `tests/v1.sh` et `tests/v2.sh` :

- `COOKIE_JAR` : fichier de cookies d’une session authentifiée comme gestionnaire ou administrateur ;
- `CSRF_TOKEN` : jeton CSRF de cette session ;
- `CLIENT_ID` : identifiant d’un client actif ;
- `DETAIL_ID` : identifiant existant pour les appels de lecture (facultatif, défaut `1`).

Enregistrez le comportement de référence de la v1 une première fois :

```bash
COOKIE_JAR=/tmp/livraison.cookies CSRF_TOKEN=... CLIENT_ID=2 DETAIL_ID=1 MODE=record bash tests/v1.sh
```

Après une modification de la v2, comparez les réponses v1 au relevé enregistré :

```bash
COOKIE_JAR=/tmp/livraison.cookies CSRF_TOKEN=... CLIENT_ID=2 DETAIL_ID=1 MODE=compare bash tests/v1.sh
```

Les réponses sont conservées localement dans `tests/.v1-reference/`, ignoré par Git. Les champs générés lors des créations (identifiant, code de suivi et horodatages) sont normalisés avant comparaison.
Le script v1 vérifie également les en-têtes `Deprecation`, `Sunset` et `Link`, ainsi que la réponse JSON `404` d’une version inconnue. Le script v2 échoue si l’un de ces en-têtes de dépréciation apparaît.
Il vérifie aussi le contrat de champs v1, l’en-tête `X-API-Version`, la négociation du média vendor, `GET /api`, le service du fichier OpenAPI et la page Swagger UI.

Les médias de négociation sont `application/vnd.livraison.v1+json` et `application/vnd.livraison.v2+json`. Sans l’un de ces médias, `/api/livraisons` utilise la v1. La spécification est accessible sur `/api/openapi.yaml` et Swagger UI sur `/api/docs`.

Exécutez les appels de vérification v2 ainsi :

```bash
COOKIE_JAR=/tmp/livraison.cookies CSRF_TOKEN=... CLIENT_ID=2 DETAIL_ID=1 bash tests/v2.sh
```

Les deux scripts créent une livraison de test, la modifient, puis la mettent à la corbeille. Ils exigent un serveur actif et une session valide.
