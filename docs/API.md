# API de gestion des livraisons

L’API expose les demandes de livraison aux versions `/api/v1` et `/api/v2`. Les deux versions utilisent le même modèle et la même base SQLite.

## Accès et exemples

Les routes sont réservées aux gestionnaires et aux administrateurs authentifiés. Les commandes ci-dessous supposent que `$BASE` contient l’adresse du serveur, `$COOKIE_JAR` un fichier de cookies de session valide et `$CLIENT_ID` l’identifiant d’un client actif. Les appels `POST`, `PUT` et `DELETE` nécessitent aussi le jeton CSRF de cette session dans `$CSRF_TOKEN`.

```bash
BASE=http://localhost:8000
COOKIE_JAR=/tmp/livraison.cookies
CLIENT_ID=2
CSRF_TOKEN='jeton-de-la-session'
ID=1
DONNEES="{\"id_client\":$CLIENT_ID,\"adresse_collecte\":\"Antananarivo\",\"adresse_destination\":\"Toamasina\",\"nom_destinataire\":\"Rakoto\",\"telephone_destinataire\":\"+261 34 00 000 00\",\"description_colis\":\"Colis de test\",\"poids\":2.5,\"date_souhaitee\":\"2026-12-20\",\"commentaire\":\"Test API\"}"
```

Les réponses ci-dessous sont des exemples : les identifiants, codes de suivi et dates sont générés par l’application.

## Routes v1

| Verbe | Adresse | Description | Réponses principales |
|---|---|---|---|
| GET | `/api/v1/livraisons` | Liste les livraisons actives, sans pagination. | `200` |
| GET | `/api/v1/livraisons/{id}` | Lit une livraison. | `200`, `404` |
| POST | `/api/v1/livraisons` | Crée une livraison. | `201`, `400` |
| PUT | `/api/v1/livraisons/{id}` | Remplace les données d’une livraison. | `200`, `400`, `404` |
| DELETE | `/api/v1/livraisons/{id}` | Place une livraison dans la corbeille. | `204`, `404` |

Toutes les réponses v1 portent les en-têtes `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` et `Link: </api/v2/livraisons>; rel="successor-version"`.

### GET `/api/v1/livraisons`

```bash
curl -i -b "$COOKIE_JAR" "$BASE/api/v1/livraisons"
```

```http
HTTP/1.1 200 OK
Content-Type: application/json
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/livraisons>; rel="successor-version"
```

```json
[
  {
    "id": 1,
    "code_suivi": "LIV-20261217-A1B2C3",
    "id_client": 2,
    "adresse_collecte": "Antananarivo",
    "adresse_destination": "Toamasina",
    "nom_destinataire": "Rakoto",
    "telephone_destinataire": "+261 34 00 000 00",
    "description_colis": "Colis de test",
    "poids": 2.5,
    "date_souhaitee": "2026-12-20",
    "commentaire": "Test API",
    "etat": "EN_ATTENTE",
    "date_creation": "2026-12-17 09:00:00",
    "date_modification": "2026-12-17 09:00:00",
    "deleted_at": null
  }
]
```

### GET `/api/v1/livraisons/{id}`

```bash
curl -i -b "$COOKIE_JAR" "$BASE/api/v1/livraisons/$ID"
```

```http
HTTP/1.1 200 OK
Content-Type: application/json
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/livraisons>; rel="successor-version"
```

```json
{
  "id": 1,
  "code_suivi": "LIV-20261217-A1B2C3",
  "id_client": 2,
  "adresse_collecte": "Antananarivo",
  "adresse_destination": "Toamasina",
  "nom_destinataire": "Rakoto",
  "telephone_destinataire": "+261 34 00 000 00",
  "description_colis": "Colis de test",
  "poids": 2.5,
  "date_souhaitee": "2026-12-20",
  "commentaire": "Test API",
  "etat": "EN_ATTENTE",
  "date_creation": "2026-12-17 09:00:00",
  "date_modification": "2026-12-17 09:00:00",
  "deleted_at": null
}
```

Si l’identifiant est absent, la réponse est `404` avec `{"erreur":"Livraison introuvable"}`.

### POST `/api/v1/livraisons`

```bash
curl -i -b "$COOKIE_JAR" -H 'Content-Type: application/json' \
  -H "X-CSRF-Token: $CSRF_TOKEN" -d "$DONNEES" "$BASE/api/v1/livraisons"
```

```http
HTTP/1.1 201 Created
Location: /api/v1/livraisons/42
Content-Type: application/json
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/livraisons>; rel="successor-version"
```

```json
{
  "id": 42,
  "code_suivi": "LIV-20261217-D4E5F6",
  "id_client": 2,
  "adresse_collecte": "Antananarivo",
  "adresse_destination": "Toamasina",
  "nom_destinataire": "Rakoto",
  "telephone_destinataire": "+261 34 00 000 00",
  "description_colis": "Colis de test",
  "poids": 2.5,
  "date_souhaitee": "2026-12-20",
  "commentaire": "Test API",
  "etat": "EN_ATTENTE",
  "date_creation": "2026-12-17 09:05:00",
  "date_modification": "2026-12-17 09:05:00",
  "deleted_at": null
}
```

Des données invalides donnent `400`, par exemple `{"erreur":"poids : nombre positif attendu"}`.

### PUT `/api/v1/livraisons/{id}`

```bash
curl -i -b "$COOKIE_JAR" -X PUT -H 'Content-Type: application/json' \
  -H "X-CSRF-Token: $CSRF_TOKEN" -d "$DONNEES" "$BASE/api/v1/livraisons/$ID"
```

```http
HTTP/1.1 200 OK
Content-Type: application/json
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/livraisons>; rel="successor-version"
```

```json
{
  "id": 42,
  "code_suivi": "LIV-20261217-D4E5F6",
  "id_client": 2,
  "adresse_collecte": "Antananarivo",
  "adresse_destination": "Toamasina",
  "nom_destinataire": "Rakoto",
  "telephone_destinataire": "+261 34 00 000 00",
  "description_colis": "Colis de test",
  "poids": 2.5,
  "date_souhaitee": "2026-12-20",
  "commentaire": "Test API",
  "etat": "EN_ATTENTE",
  "date_creation": "2026-12-17 09:05:00",
  "date_modification": "2026-12-17 09:07:00",
  "deleted_at": null
}
```

Une livraison inexistante donne `404`; des données invalides donnent `400`.

### DELETE `/api/v1/livraisons/{id}`

```bash
curl -i -b "$COOKIE_JAR" -X DELETE \
  -H "X-CSRF-Token: $CSRF_TOKEN" "$BASE/api/v1/livraisons/$ID"
```

```http
HTTP/1.1 204 No Content
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/livraisons>; rel="successor-version"
```

La réponse n’a pas de corps. Un identifiant absent ou déjà supprimé donne `404`.

## Routes v2

| Verbe | Adresse | Description | Réponses principales |
|---|---|---|---|
| GET | `/api/v2/livraisons?page=1&limite=10&etat=EN_ATTENTE` | Liste paginée, filtrable par état. | `200`, `400` |
| GET | `/api/v2/livraisons/{id}` | Lit une livraison. | `200`, `404` |
| POST | `/api/v2/livraisons` | Crée une livraison. | `201`, `400` |
| PUT | `/api/v2/livraisons/{id}` | Remplace les données d’une livraison. | `200`, `400`, `404` |
| DELETE | `/api/v2/livraisons/{id}` | Place une livraison dans la corbeille. | `204`, `404` |

### GET `/api/v2/livraisons`

`page` commence à 1, `limite` vaut 10 par défaut et est plafonnée à 100. `etat` est facultatif ; les valeurs possibles sont `EN_ATTENTE`, `ACCEPTEE`, `REFUSEE`, `ANNULEE`, `AFFECTEE`, `RECUPEREE`, `EN_TRANSIT`, `LIVREE` et `ECHEC`.

```bash
curl -i -b "$COOKIE_JAR" \
  "$BASE/api/v2/livraisons?page=1&limite=5&etat=EN_ATTENTE"
```

```http
HTTP/1.1 200 OK
Content-Type: application/json
```

```json
{
  "data": [
    {
      "id": 1,
      "code_suivi": "LIV-20261217-A1B2C3",
      "id_client": 2,
      "adresse_collecte": "Antananarivo",
      "adresse_destination": "Toamasina",
      "nom_destinataire": "Rakoto",
      "telephone_destinataire": "+261 34 00 000 00",
      "description_colis": "Colis de test",
      "poids": 2.5,
      "date_souhaitee": "2026-12-20",
      "commentaire": "Test API",
      "etat": "EN_ATTENTE",
      "cree_le": "2026-12-17 09:00:00",
      "modifie_le": "2026-12-17 09:00:00"
    }
  ],
  "meta": { "page": 1, "limite": 5, "total": 1 }
}
```

Un filtre ou un paramètre de pagination invalide donne `400`, par exemple `{"erreur":{"code":"ETAT_INVALIDE","message":"L’état demandé est invalide.","champs":{"etat":"valeur non autorisée"}}}`.

### GET `/api/v2/livraisons/{id}`

```bash
curl -i -b "$COOKIE_JAR" "$BASE/api/v2/livraisons/$ID"
```

```http
HTTP/1.1 200 OK
Content-Type: application/json
```

```json
{
  "id": 1,
  "code_suivi": "LIV-20261217-A1B2C3",
  "id_client": 2,
  "adresse_collecte": "Antananarivo",
  "adresse_destination": "Toamasina",
  "nom_destinataire": "Rakoto",
  "telephone_destinataire": "+261 34 00 000 00",
  "description_colis": "Colis de test",
  "poids": 2.5,
  "date_souhaitee": "2026-12-20",
  "commentaire": "Test API",
  "etat": "EN_ATTENTE",
  "cree_le": "2026-12-17 09:00:00",
  "modifie_le": "2026-12-17 09:00:00"
}
```

Si l’identifiant est absent, la réponse est `404` avec `{"erreur":{"code":"RESSOURCE_INTROUVABLE","message":"Livraison introuvable.","champs":{}}}`.

### POST `/api/v2/livraisons`

```bash
curl -i -b "$COOKIE_JAR" -H 'Content-Type: application/json' \
  -H "X-CSRF-Token: $CSRF_TOKEN" -d "$DONNEES" "$BASE/api/v2/livraisons"
```

```http
HTTP/1.1 201 Created
Location: /api/v2/livraisons/42
Content-Type: application/json
```

```json
{
  "id": 42,
  "code_suivi": "LIV-20261217-D4E5F6",
  "id_client": 2,
  "adresse_collecte": "Antananarivo",
  "adresse_destination": "Toamasina",
  "nom_destinataire": "Rakoto",
  "telephone_destinataire": "+261 34 00 000 00",
  "description_colis": "Colis de test",
  "poids": 2.5,
  "date_souhaitee": "2026-12-20",
  "commentaire": "Test API",
  "etat": "EN_ATTENTE",
  "cree_le": "2026-12-17 09:05:00",
  "modifie_le": "2026-12-17 09:05:00"
}
```

Une erreur de validation donne un objet détaillé, par exemple `{"erreur":{"code":"VALIDATION","message":"Les données envoyées sont invalides.","champs":{"poids":"nombre positif attendu"}}}`.

### PUT `/api/v2/livraisons/{id}`

```bash
curl -i -b "$COOKIE_JAR" -X PUT -H 'Content-Type: application/json' \
  -H "X-CSRF-Token: $CSRF_TOKEN" -d "$DONNEES" "$BASE/api/v2/livraisons/$ID"
```

```http
HTTP/1.1 200 OK
Content-Type: application/json
```

```json
{
  "id": 42,
  "code_suivi": "LIV-20261217-D4E5F6",
  "id_client": 2,
  "adresse_collecte": "Antananarivo",
  "adresse_destination": "Toamasina",
  "nom_destinataire": "Rakoto",
  "telephone_destinataire": "+261 34 00 000 00",
  "description_colis": "Colis de test",
  "poids": 2.5,
  "date_souhaitee": "2026-12-20",
  "commentaire": "Test API",
  "etat": "EN_ATTENTE",
  "cree_le": "2026-12-17 09:05:00",
  "modifie_le": "2026-12-17 09:07:00"
}
```

Les erreurs utilisent le format détaillé v2 ; une livraison absente donne `404`.

### DELETE `/api/v2/livraisons/{id}`

```bash
curl -i -b "$COOKIE_JAR" -X DELETE \
  -H "X-CSRF-Token: $CSRF_TOKEN" "$BASE/api/v2/livraisons/$ID"
```

```http
HTTP/1.1 204 No Content
```

La réponse n’a pas de corps. Un identifiant absent ou déjà supprimé donne `404` au format d’erreur v2.

## Différences entre v1 et v2

| Élément | v1 | v2 |
|---|---|---|
| Liste | Tableau JSON direct | Objet `{ "data": [...], "meta": {...} }` |
| Pagination | Aucune | `page` et `limite`, avec `total` dans `meta` |
| Filtre de liste | Aucun | Paramètre facultatif `etat` |
| Dates | `date_creation`, `date_modification` | `cree_le`, `modifie_le` |
| Types | Valeurs fournies par SQLite | `id` et `id_client` entiers, `poids` décimal |
| Erreurs | `{ "erreur": "message" }` | `{ "erreur": { "code": "...", "message": "...", "champs": {...} } }` |
| Dépréciation | En-têtes `Deprecation`, `Sunset` et `Link` | Aucun en-tête de dépréciation |

Le domaine Livraison n’a pas de champs `montant`, `client` ou `statut` comme l’exemple générique du TP. Il utilise `poids`, `id_client` et `etat`.

## Calendrier et migration

- Dépréciation de la v1 annoncée : **17 décembre 2026**.
- Retrait prévu (`Sunset`) : **30 juin 2027 à 23:59:59 GMT**.

Pour migrer, changez la base d’URL vers `/api/v2/livraisons`, adaptez le traitement de la liste à `data` et `meta`, renommez les champs de date et gérez les erreurs structurées. Les paramètres de filtre et de pagination v2 sont facultatifs ; les opérations de création, modification et suppression gardent leurs routes et verbes.

## Découverte, négociation et OpenAPI

`GET /api` est public et liste les versions ainsi que leur état : v1 est `dépréciée`, v2 est `stable`.

```bash
curl -i "$BASE/api"
```

```json
{
  "versions": [
    { "version": "v1", "etat": "dépréciée", "url": "/api/v1", "sunset": "2027-06-30T23:59:59Z" },
    { "version": "v2", "etat": "stable", "url": "/api/v2" }
  ]
}
```

Les routes `/api/v1/...` et `/api/v2/...` renvoient respectivement `X-API-Version: 1` et `X-API-Version: 2`. La route sans version `/api/livraisons` négocie le format avec `Accept`; sans média vendor reconnu, elle choisit la v1.

```bash
curl -i -b "$COOKIE_JAR" -H 'Accept: application/vnd.livraison.v2+json' \
  "$BASE/api/livraisons?page=1&limite=5"
```

La réponse utilise le format v2 et contient `X-API-Version: 2`. Pour demander explicitement la v1, utilisez `Accept: application/vnd.livraison.v1+json`; cette réponse conserve aussi les en-têtes de dépréciation.

La spécification OpenAPI est disponible dans [`openapi.yaml`](openapi.yaml) et servie à `/api/openapi.yaml`. La page Swagger UI est disponible à `/api/docs` et charge Swagger UI depuis un CDN ; elle nécessite donc un accès réseau au CDN dans le navigateur.
