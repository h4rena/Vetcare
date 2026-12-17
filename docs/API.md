# API — Commandes

Base URL : `http://localhost:8000` (ou l'hôte de déploiement). Les deux versions utilisent la même table `commandes` et la même règle de validation (`CommandeModel::valider`) : modifier une règle la change pour l'API v1, l'API v2 **et** le formulaire web.

| Version | Préfixe | État |
|---------|---------|------|
| v1 | `/api/v1` | Dépréciée (en-têtes `Deprecation` / `Sunset` / `Link`) |
| v2 | `/api/v2` | Stable, version de remplacement |

Toutes les réponses sont en JSON. `{id}` désigne un identifiant numérique.

## 1. Routes et codes de retour

### v1 — `/api/v1` (dépréciée)

| Verbe | Adresse | Description | Codes de retour |
|-------|---------|-------------|-----------------|
| `GET` | `/api/v1/commandes` | Liste toutes les commandes (tableau brut) | `200` |
| `GET` | `/api/v1/commandes/{id}` | Lit une commande | `200`, `404` |
| `POST` | `/api/v1/commandes` | Crée une commande | `201` (+ `Location`), `400` |
| `PUT` | `/api/v1/commandes/{id}` | Remplace une commande | `200`, `400`, `404` |
| `DELETE` | `/api/v1/commandes/{id}` | Supprime une commande | `204` (corps vide), `404` |

Toutes les réponses v1 portent les en-têtes de dépréciation :

```http
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
```

### v2 — `/api/v2` (stable)

| Verbe | Adresse | Description | Codes de retour |
|-------|---------|-------------|-----------------|
| `GET` | `/api/v2/commandes` | Liste paginée et filtrable (`?page=1&limite=10&statut=payee`) | `200`, `400` |
| `GET` | `/api/v2/commandes/{id}` | Lit une commande | `200`, `404` |
| `POST` | `/api/v2/commandes` | Crée une commande | `201` (+ `Location`), `400` |
| `PUT` | `/api/v2/commandes/{id}` | Remplace une commande | `200`, `400`, `404` |
| `DELETE` | `/api/v2/commandes/{id}` | Supprime une commande | `204` (corps vide), `404` |

`page` commence à 1, `limite` est comprise entre 1 et 50 (défaut 10), `statut` accepte `en_attente`, `payee`, `annulee`.

## 2. Exemples curl et réponses

Les corps ci-dessous sont les réponses réelles (JSON compact) ; les identifiants créés (`7`, `8`) dépendent de l'état de la base.

### v1

**Liste**

```bash
curl http://localhost:8000/api/v1/commandes
```

```http
HTTP/1.1 200 OK
```

```json
[{"id":1,"client":"Amina Client démonstration 01","montant":90000,"statut":"payee","date_cmd":"2026-12-01"},{"id":2,"client":"Noah Client démonstration 02","montant":18000,"statut":"payee","date_cmd":"2026-12-03"}]
```

**Lecture d'une commande**

```bash
curl http://localhost:8000/api/v1/commandes/1
```

```http
HTTP/1.1 200 OK
```

```json
{"id":1,"client":"Amina Client démonstration 01","montant":90000,"statut":"payee","date_cmd":"2026-12-01"}
```

Si l'identifiant n'existe pas : `404` et `{"erreur":"Commande introuvable"}`.

**Création**

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
```

```http
HTTP/1.1 201 Created
Location: /api/v1/commandes/7
```

```json
{"id":7}
```

**Modification**

```bash
curl -X PUT http://localhost:8000/api/v1/commandes/1 \
  -H 'Content-Type: application/json' \
  -d '{"client":"Rakoto","montant":18000,"statut":"payee","date_cmd":"2026-12-15"}'
```

```http
HTTP/1.1 200 OK
```

```json
{"message":"Commande modifiée"}
```

**Suppression**

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/1
```

```http
HTTP/1.1 204 No Content
```

Corps vide. Sur un identifiant inexistant : `404` et `{"erreur":"Commande introuvable"}`.

**Erreur de validation (format imposé de la v1 : un simple message)**

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -d '{"client":"Rakoto","montant":-1,"statut":"en_attente","date_cmd":"2026-12-15"}'
```

```http
HTTP/1.1 400 Bad Request
```

```json
{"erreur":"montant : entier positif attendu"}
```

Un corps JSON invalide renvoie également `400` avec `{"erreur":"Corps JSON invalide"}`.

### v2

**Liste paginée et filtrée**

```bash
curl 'http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=payee'
```

```http
HTTP/1.1 200 OK
```

```json
{"data":[{"id":2,"client":"Noah Client démonstration 02","montant":{"valeur":18000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-03"},{"id":4,"client":"Moussa Client démonstration 04","montant":{"valeur":10000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-06"},{"id":6,"client":"Leo Client démonstration 06","montant":{"valeur":12000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-09"}],"meta":{"page":1,"limite":5,"total":3}}
```

Un `statut` non autorisé renvoie `400` avec `{"erreur":{"code":"VALIDATION","message":"Paramètres invalides.","champs":{"statut":"Statut non autorisé."}}}`.

**Lecture d'une commande**

```bash
curl http://localhost:8000/api/v2/commandes/2
```

```http
HTTP/1.1 200 OK
```

```json
{"data":{"id":2,"client":"Noah Client démonstration 02","montant":{"valeur":18000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-03"},"meta":{}}
```

Si l'identifiant n'existe pas : `404` et `{"erreur":{"code":"NOT_FOUND","message":"Commande introuvable.","champs":{}}}`.

**Création**

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H 'Content-Type: application/json' \
  -d '{"client":"Rakoto","montant":{"valeur":15000,"devise":"MGA"},"statut":"en_attente","date_commande":"2026-12-15"}'
```

```http
HTTP/1.1 201 Created
Location: /api/v2/commandes/8
```

```json
{"data":{"id":8,"client":"Rakoto","montant":{"valeur":15000,"devise":"MGA"},"statut":"en_attente","date_commande":"2026-12-15"},"meta":{}}
```

**Modification**

```bash
curl -X PUT http://localhost:8000/api/v2/commandes/2 \
  -H 'Content-Type: application/json' \
  -d '{"client":"Rakoto","montant":{"valeur":18000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-15"}'
```

```http
HTTP/1.1 200 OK
```

```json
{"data":{"id":2,"client":"Rakoto","montant":{"valeur":18000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-15"},"meta":{}}
```

**Suppression**

```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/2
```

```http
HTTP/1.1 204 No Content
```

Corps vide. Sur un identifiant inexistant : `404` et `{"erreur":{"code":"NOT_FOUND","message":"Commande introuvable.","champs":{}}}`.

**Erreur de validation**

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H 'Content-Type: application/json' \
  -d '{"client":"","montant":{"valeur":-1,"devise":"USD"},"statut":"inconnu","date_commande":"date-invalide"}'
```

```http
HTTP/1.1 400 Bad Request
```

```json
{"erreur":{"code":"VALIDATION","message":"Les données de la commande sont invalides.","champs":{"client":"obligatoire","montant":"La devise doit être MGA.","statut":"statut non autorisé","date_commande":"format AAAA-MM-JJ attendu"}}}
```

Un corps JSON invalide renvoie `400` avec `{"erreur":{"code":"JSON_INVALIDE","message":"Le corps doit contenir un objet JSON valide.","champs":{}}}`.

## 3. Différences entre v1 et v2

Cahier des changements de la partie 7 :

| # | Changement | v1 | v2 |
|---|------------|----|----|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Nom du champ date | `date_cmd` | `date_commande` |
| 3 | Forme du montant | `15000` | `{ "valeur": 15000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?statut=payee` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }` |

Le SQL n'est pas dupliqué : un seul modèle (`CommandeModel`) fournit les données brutes ; le format de la v2 est appliqué par `CommandePresenterV2` sans toucher au modèle.

## 4. Calendrier de retrait de la v1

| Étape | Date | Effet |
|-------|------|-------|
| v2 disponible | 17 décembre 2026 | Nouvelles routes `/api/v2`, format cassant |
| Dépréciation de la v1 | 17 décembre 2026 | En-têtes `Deprecation: true`, `Sunset` et `Link` sur toutes les réponses v1 ; la v1 reste fonctionnelle |
| Sunset (retrait de la v1) | **30 juin 2027, 23:59:59 GMT** (`Wed, 30 Jun 2027 23:59:59 GMT`) | Les routes `/api/v1` seront retirées ; utiliser `/api/v2` |

Jusqu'au Sunset, les clients v1 continuent de fonctionner : seuls les en-têtes changent, le corps des réponses reste identique.

## 5. Migration d'un client v1 vers v2

1. Remplacez le préfixe `/api/v1` par `/api/v2` dans toutes les URLs appelées.
2. Lisez le résultat dans `data` (et `meta` pour la page, la limite et le total).
3. Renommez `date_cmd` en `date_commande` en lecture comme en écriture.
4. Envoyez `montant` sous forme de `{ "valeur": 15000, "devise": "MGA" }` au lieu d'un entier.
5. Traitez `erreur` comme un objet `{ code, message, champs }` et affichez les erreurs champ par champ.

## 6. Découverte, en-tête et négociation

### `GET /api` — catalogue des versions

```bash
curl -i http://localhost:8000/api
```

```http
HTTP/1.1 200 OK
X-API-Version: 2
```

```json
{"versions":[{"version":"v1","etat":"dépréciée","url":"/api/v1","documentation":"/docs/api","sunset":"Wed, 30 Jun 2027 23:59:59 GMT"},{"version":"v2","etat":"stable","url":"/api/v2","documentation":"/docs/api"}]}
```

### En-tête `X-API-Version: 2`

Toutes les réponses générées par l'application (pages HTML, routes JSON, erreurs 404/500) portent `X-API-Version: 2`. Il indique la **version courante de l'API**, pas la version du corps retourné : une réponse `/api/v1` a donc `X-API-Version: 2` en plus de ses en-têtes `Deprecation` / `Sunset` / `Link`. Les fichiers statiques (`/openapi.yaml`, `/assets/…`) sont servis directement par le serveur web et n'ont pas cet en-tête.

### Négociation par en-tête `Accept`

En plus des URL versionnées, les cinq mêmes opérations existent sans version : `/api/commandes` et `/api/commandes/{id}`. Le format est choisi par `Accept` ; une URL explicitement versionnée reste prioritaire.

| `Accept` | Version utilisée |
|----------|------------------|
| `application/vnd.vetcare.v1+json` | v1 (avec en-têtes de dépréciation) |
| `application/vnd.vetcare.v2+json` | v2 |
| `application/json`, `*/*` ou en-tête absent | v2 (défaut stable) |
| version inconnue (ex. `v9`) ou type non JSON | `406 Not Acceptable` |

```bash
curl -i http://localhost:8000/api/commandes/1 \
  -H 'Accept: application/vnd.vetcare.v2+json'
```

```http
HTTP/1.1 200 OK
X-API-Version: 2
```

```json
{"data":{"id":1,"client":"Rakoto","montant":{"valeur":15000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-15"},"meta":{}}
```

```bash
curl -i http://localhost:8000/api/commandes/1 \
  -H 'Accept: application/vnd.vetcare.v9+json'
```

```http
HTTP/1.1 406 Not Acceptable
```

```json
{"erreur":{"code":"NOT_ACCEPTABLE","message":"Accept non pris en charge : utilisez application/vnd.vetcare.v1+json ou application/vnd.vetcare.v2+json.","champs":{}}}
```

### Documentation interactive et contrat de non-régression

- **Swagger UI** : `http://localhost:8000/docs/api`, alimenté par `http://localhost:8000/openapi.yaml` (spec OpenAPI 3.0 minimale, déposée dans `public/`).
- **Test de contrat v1** : `tests/Unit/CommandeControllerV1ContractTest.php` fige les noms, l'ordre et la présence des champs des réponses v1, ainsi que le format `{ "erreur": "..." }`. Toute modification de champ fait échouer `composer test`.
