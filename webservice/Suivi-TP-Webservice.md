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
| 1 | Isoler le modèle | À faire |10|correction tabl|
| 2 | Première route API v1 | fait | 5  | |
| 3 | Codes HTTP et erreurs JSON | fait | 10 | feat(api): réponses d'erreur JSON |
| 4 | POST, PUT, DELETE | fait | 20 | feat(api): création, modification, suppression |
| 5 | Validation et format d'erreur v1 | fait| 20 | feat(api): validation partagée |
| 6 | Pourquoi versionner (exercice) | fait | 30 | |
| 7 | Version 2 | fait | 45 | `3e59a49` (merge `21ead2e`) |
| 8 | Dépréciation de la v1 | fait | 15 | `482f8a0` (merge `b1b571d`) |
| 9 | Documentation | fait | 30 | `2f95a22` (`docs/API.md`) |
| 10 | Facultatif | fait | 60 | `7fc5efb` (catalogue, en-tête, Accept, contrat v1, OpenAPI/Swagger) |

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
    curl -s "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=payee"
    {"data":[],"meta":{"page":1,"limite":5,"total":0}}⏎   
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)

    curl -i http://localhost:8000/api/v1/commandes | head -n 12

    % Total    % Received % Xferd  Average Speed  Time    Time    Time   Current
                                    Dload  Upload  Total   Spent   Left   Speed
    100      2   0      2   0      0    457      0                              0
    HTTP/1.1 200 OK
    Host: localhost:8000
    Date: Thu, 17 Dec 2026 10:11:41 GMT
    Connection: close
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Le client lit les champs qu'il connaît et ignore le nouveau, donc son comportement reste identique (sauf validation stricte du schéma). |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Le client cherche `date_cmd` et obtient `undefined`, donc l'affichage ou le traitement de la date casse. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le type passe de nombre à objet : un calcul ou un formatage direct de `montant` échoue. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Sans paramètre la réponse reste exactement la même ; le filtre n'est appliqué que pour les clients qui le demandent. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Le client itère sur un tableau et reçoit un objet, donc `map`/`forEach` échoue tant qu'il n'utilise pas `.data`. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Le client attend 200 avec `[]` ; un 404 déclenche son chemin d'erreur au lieu d'afficher une liste vide. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

`GET /api/v1/commandes` renvoie `200 OK` avec `[]` : un tableau JSON vide, donc du JSON parfaitement valide (vérifié sur une base SQLite en mémoire : `CommandeModel::lister()` retourne `array()`). Un client peut donc toujours parcourir la réponse sans avoir à gérer une erreur. La v2 renvoie également `200`, mais avec l'enveloppe `{"data":[],"meta":{"page":1,"limite":10,"total":0}}` — le tableau vide est simplement déplacé dans `data`.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que les deux versions appellent le même `CommandeModel` (`lister`, `trouver`, `compter`, `creer`, `modifier`, `supprimer`) : seule la **présentation** diffère. La v2 ajoute trois arguments facultatifs à `lister($statut = null, $limite = null, $decalage = 0)` et un filtre à `compter($statut = null)` ; appelés sans argument par la v1, ils gardent exactement le même comportement. Une seule requête SQL et une seule table `commandes` : la v2 transmet ses paramètres de pagination au modèle et transforme le résultat avec `CommandePresenterV2`.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans `App\Model\CommandeModel::valider()` uniquement : **1 fichier à modifier**. La méthode est déjà appelée depuis 5 endroits répartis dans 2 contrôleurs : `CommandeControllerV1::creer()`, `::modifier()` et `::store()` (le formulaire web `/commandes`), puis `CommandeControllerV2::creer()` et `::modifier()`. Ni les contrôleurs ni les vues n'ont à changer. La v2 convertit simplement ses clés avant l'appel (`montant.valeur` → `montant`, `date_commande` → `date_cmd`) et remappe `date_cmd` en `date_commande` dans les erreurs renvoyées.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre facultatif `?statut=payee` : c'est le seul changement compatible du classement de la partie 6, car sans paramètre la réponse reste exactement la même. Ajouter un champ comme `email` aurait aussi été compatible, mais ce n'était pas une évolution demandée par le cahier. Les `?page`/`?limite` ne seraient compatibles que si leurs valeurs par défaut renvoyaient toute la liste ; notre v2 limite par défaut à 10, ce qui modifie déjà la réponse et justifie une nouvelle version. Nous avons préféré **geler la v1** : les clients existants (page Vue, application mobile, script du partenaire) ne changent pas de format, toutes les améliorations passent par la v2, et la migration est annoncée avec `Deprecation` + `Sunset`. Elle devient ainsi opt-in et planifiable au lieu d'être imposée.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | **oui** — `200`, tableau nu `[{id,client,montant,statut,date_cmd}, …]` | Aucune |
| Un élément | **oui** — `200`, objet à 5 champs dans le même ordre | Aucune |
| Élément inexistant (404) | **oui** — `404 {"erreur":"Commande introuvable"}` | Aucune |
| Création | **oui** — `201 {"id":N}` + `Location: /api/v1/commandes/N` | Aucune |
| Validation (400) | **oui** — `400 {"erreur":"client : obligatoire"}` (premier champ) | Aucune |
| Suppression | **oui** — `204`, corps vide | Aucune |

**Comment c'est vérifié** : `git diff 3251384..HEAD -- app/api/v1/CommandeControllerV1.php` est vide — le contrôleur v1 n'a pas été retouché quand la v2 a été ajoutée (`3e59a49`). Le script `app/api/tests/v1.sh` passe ses 9 appels avec les statuts attendus (200/404/400/201/200/204) sur une copie de la base, et `tests/Unit/CommandeControllerV1ContractTest.php` gèle les noms, l'ordre et la présence des champs ainsi que le format d'erreur (5 tests, 16 assertions).

**Nuance** : seuls les **en-têtes** ont volontairement évolué après la v2 — `Deprecation` / `Sunset` / `Link` (partie 8) puis `X-API-Version: 2` (partie 10). Les **corps** de réponse v1 sont identiques.

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 2 → 9 (probes curl) | Le `database/veto.db` configuré était vide (0 octet) alors que les données de démonstration se trouvaient dans `app/config....databaseveto.db`, au nom inattendu. | Copier la base dans `/tmp/opencode/*.db` puis lancer `DB_SQLITE_PATH=/tmp/opencode/*.db php -S 127.0.0.1:8013 -t public` : les curl portent sur une copie et la base du projet n'est jamais modifiée. Question ouverte : normaliser le nom du fichier SQLite dans `config.php`. |
| 5 / 7 (validation) | Risque de dupliquer la règle de validation dans la v1, la v2 et le formulaire web `/commandes`, avec des messages qui divergent. | Centralisation dans `CommandeModel::valider()` (1 seul fichier à modifier) ; la v2 traduit ses clés avant validation et remappe les noms d'erreurs après. Vérifié par `composer check`. |
| 1 / 7 (architecture) | Les contrôleurs API du TP utilisent le facade statique `Flight::`, alors que les conventions du projet demandent l'injection de `flight\Engine`. | On garde le style existant pour ne pas casser le contrat v1, et on injecte `Engine` dans les nouveaux contrôleurs de la partie 10 ; `Flight::setEngine($app)` dans les tests permet de tester sans boot complet. Question ouverte : migrer les contrôleurs API sous `App\Controller` sans changer une seule réponse. |
| 10 (Swagger UI) | La CSP globale de `SecurityHeadersMiddleware` bloquait le bundle JavaScript chargé depuis un CDN. | CSP dédiée à `/docs/api` uniquement : origine `https://cdn.jsdelivr.net` explicite pour `style-src`, `font-src` et `img-src`, nonce conservé pour `script-src`, ni `*` ni `unsafe-eval` ; documenté dans `SECURITY.md`. |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 2 à 5 | Copilot SDK dans VS Code | Comprendre les erreurs PHP/Flight, les routes API, les codes HTTP et la validation des commandes. | Explications adaptées au code existant; les conseils ont été confrontés à l'architecture du projet. | Lecture des contrôleurs et modèles, tests PHPUnit et requêtes curl v1. |
| 7 | Copilot SDK dans VS Code | Ajouter au modèle le filtre par statut, la limite, le décalage et le comptage pour la v2. | Implémentation adaptée : `lister()` conserve son comportement sans argument et les valeurs SQL sont liées avec des paramètres préparés. | `CommandeModelTest` vérifie la liste sans argument, le filtre, `compter()`, la limite et le décalage; 133 tests et 461 assertions réussis à cette étape, PHPStan sans erreur. |
| 7 | Copilot SDK dans VS Code | Créer le présentateur v2, avec le format de données et d'erreurs demandé. | Proposition adaptée au contrat du TP : les réponses v1 restent séparées; les corps v2 convertissent `montant` et `date_commande`. | Tests PHPUnit et PHPStan; curl v2 pour liste filtrée/paginée, création, lecture, suppression, validation et route inconnue; comparaison du script v1 avec la référence. |
| 8 | Copilot SDK dans VS Code | Ajouter les en-têtes de dépréciation seulement aux routes v1 et contrôler les routes inconnues. | Middleware adapté au fonctionnement du groupe de routes Flight; le lien de remplacement a été revérifié contre l'exemple du TP. | Test unitaire du middleware, curl des en-têtes v1 et du 404 JSON v9; `v1.sh` relancé avec comparaison des corps et statuts. |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

Au debut de la pagination v2, l'IA a proposé une approche avec `Paginator` et `ListQuery`. Après vérification du cahier de la partie 7, nous avons retenu l'approche demandée par le TP : faire accepter à `CommandeModel::lister()` le statut, la limite et le décalage, puis ajouter `compter($statut)`. L'approche initiale n'était pas nécessairement incorrecte, mais elle ne suivait pas l'interface explicitement demandée.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| ETU003945 (`Panini-Tacos`) | Partie 3 (réponses d'erreur JSON `41466de`), parties 4 (POST/PUT/DELETE `949f411`) et 7 (v2 `3e59a49`), partie 8 (dépréciation `482f8a0`) | Relecture de la validation partagée et des curl de non-régression v1 |
| ETU003958 (`h4rena`) | Partie 2 (`0ee1467`), partie 4 (suite `552aab0`), partie 5 (validation partagée `3251384`), parties 9 (`2f95a22`) et 10 (`7fc5efb`) | Relecture de la v2 et passage de `composer check` (160 tests / 521 assertions) |


---

## 9. Bilan

**Trois notions retenues :**

1. **Versionner, c'est ne jamais casser un client existant.** On ajoute `/api/v2` au lieu de modifier la v1, on annonce la migration avec `Deprecation` + `Sunset`, et on prouve la non-régression avec un script curl (`app/api/tests/v1.sh`) plus un test de contrat qui fige les champs.
2. **Une règle métier s'écrit une seule fois.** `CommandeModel::valider()` sert la v1, la v2 et le formulaire web ; les versions ne dupliquent ni SQL ni validation, elles adaptent seulement les clés d'entrée et la présentation (`data` / `meta`).
3. **Le versionnement peut aussi passer par l'en-tête `Accept`.** `/api/commandes` garde une URL stable et le format change selon `application/vnd.vetcare.v1+json` ou `v2+json`, avec un `406` sur une version inconnue — l'URL reste le mode principal et l'en-tête le complément.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Embarquer `swagger-ui-dist` dans le dépôt (au lieu du CDN jsDelivr) pour fonctionner hors ligne et supprimer l'assouplissement CSP de `/docs/api` ; puis migrer les contrôleurs API vers `App\Controller` avec injection de `flight\Engine` pour aligner tout le code sur les conventions du projet — le test de contrat v1 garantit qu'aucune réponse ne change pendant cette refonte.

