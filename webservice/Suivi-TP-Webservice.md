# Suivi — TP Webservices REST avec versions

**Binôme** : ETU003945 - ETU003958
**Classe / promotion** : s5/ promotion 18
**Dépôt Git** : https://github.com/h4rena/Vetcare

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | fait|15|correction table|
| 1 | Isoler le modèle | À faire | | |
| 2 | Première route API v1 | fait | 5  | |
| 3 | Codes HTTP et erreurs JSON | fait | 10 | feat(api): réponses d'erreur JSON |
| 4 | POST, PUT, DELETE | fait | 20 | feat(api): création, modification, suppression |
| 5 | Validation et format d'erreur v1 | fait| 20 | feat(api): validation partagée |
| 6 | Pourquoi versionner (exercice) | fait | 30 | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
(commande + réponse)
    curl -i http://localhost:8000/api/v1/commandes

    HTTP/1.1 200 OK
    Host: localhost:8000
    Date: Thu, 17 Dec 2026 07:26:09 GMT
    Connection: close
    X-Powered-By: PHP/8.5.13
```

### Partie 3 — 404 JSON

```
(commande + réponse)
    curl -i http://localhost:8000/api/v1/commandes/99999 

    HTTP/1.1 404 Not Found
    Host: localhost:8000
    Date: Thu, 17 Dec 2026 07:
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
    #creation
    curl -i -X POST http://localhost:8000/api/v1/commandes \
            -H "Content-Type: application/json" \
            -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
            
    HTTP/1.1 201 Created
    Host: localhost:8000
    Date: Thu, 17 Dec 2026 07:28:49 GMT
    Connection: close

    #modification
    curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
            -H "Content-Type: application/json" \
            -d '{"client":"Rakoto","montant":18000,"statut":"payee","date_cmd":"2026-12-15"}'

    HTTP/1.1 200 OK
    Host: localhost:8000
    Date: Thu, 17 Dec 2026 07:29:38 GMT
    Connection: close

    #suppression
    curl -i -X DELETE http://localhost:8000/api/v1/commandes/1

    HTTP/1.1 204 No Content
    Host: localhost:8000
    Date: Thu, 17 Dec 2026 07:30:40 GMT
    Connection: close
    X-Powered-By: PHP/8.5.13
```

### Partie 5 — Validation (400)

```
(commande + réponse)
    curl -i -X POST http://localhost:8000/api/v1/commandes \
            -H "Content-Type: application/json" -d '{"client":"","montant":-5}'
            
    HTTP/1.1 400 Bad Request
    Host: localhost:8000
    Date: Thu, 17 Dec 2026 07:32:11 GMT
    Connection: close
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | | |
| 2 | Renommer `date_cmd` en `date_commande` | | |
| 3 | Passer `montant` à un objet `{valeur, devise}` | | |
| 4 | Ajouter le paramètre facultatif `?statut=` | | |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | | |
| 6 | Renvoyer 404 au lieu d'une liste vide | | |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

…

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


