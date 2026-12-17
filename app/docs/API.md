# API des commandes

Toutes les réponses sont en JSON. La v1 conserve son format historique; la v2 utilise une enveloppe `data` / `meta`, expose les montants en MGA et le champ date sous le nom `date_commande`.

## V1

Base URL : `/api/v1`

| Méthode | Route | Description |
|---|---|---|
| GET | `/commandes` | Liste sans pagination |
| GET | `/commandes/{id}` | Lire une commande |
| POST | `/commandes` | Créer une commande |
| PUT | `/commandes/{id}` | Remplacer les données d'une commande |
| DELETE | `/commandes/{id}` | Supprimer une commande |

Les réponses et corps de requête v1 ne sont pas modifiés par la v2.

## V2

Base URL : `/api/v2`

| Méthode | Route | Description |
|---|---|---|
| GET | `/commandes?page=1&limite=10&statut=payee` | Liste filtrée et paginée |
| GET | `/commandes/{id}` | Lire une commande |
| POST | `/commandes` | Créer une commande |
| PUT | `/commandes/{id}` | Modifier une commande |
| DELETE | `/commandes/{id}` | Supprimer une commande |

La limite par défaut est 10 et la limite maximale est 50. Le filtre `statut` est facultatif; les valeurs autorisées sont `en_attente`, `payee` et `annulee`.

Une commande v2 est représentée ainsi :

```json
{
  "id": 1,
  "client": "Rakoto",
  "montant": { "valeur": 15000, "devise": "MGA" },
  "statut": "payee",
  "date_commande": "2026-12-15"
}
```

Exemple de liste :

```json
{
  "data": [],
  "meta": { "page": 1, "limite": 10, "total": 0 }
}
```

Pour créer ou modifier une commande, envoyer `client`, `montant` sous la forme `{ "valeur": 15000, "devise": "MGA" }`, `statut` et `date_commande`.

Les erreurs v2 utilisent la forme suivante; les erreurs de validation indiquent les champs concernés :

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Les données de la commande sont invalides.",
    "champs": { "client": "obligatoire" }
  }
}
```

Exemple :

```bash
curl "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=payee"
```