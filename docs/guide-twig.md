# Guide Twig

Twig est un moteur de templates pour PHP : il sépare la logique de présentation (HTML) de la logique applicative. Il est notamment utilisé par Symfony et permet d’écrire des templates lisibles, sûrs et réutilisables. [web:3][web:4]

## Installation

### Projet PHP classique

Installez Twig avec Composer :

```bash
composer require "twig/twig:^3.0"
```

Cette commande installe la bibliothèque Twig, recommandée via Composer. [web:3][web:5]

### Projet Symfony

Dans une application Symfony utilisant Symfony Flex :

```bash
composer require symfony/twig-bundle
```

Symfony fournit également une intégration directe de Twig ; la commande `composer require twig` peut aussi être utilisée pour installer le package de templates. [web:2][web:13][web:15]

## Syntaxe de base

Twig utilise trois délimiteurs principaux :

| Syntaxe | Rôle | Exemple |
|---|---|---|
| `{{ }}` | Affiche une variable ou le résultat d’une expression | `{{ user.name }}` |
| `{% %}` | Exécute une instruction : condition, boucle, bloc, etc. | `{% if user %} ... {% endif %}` |
| `{# #}` | Commentaire, non affiché dans le HTML final | `{# commentaire #}` |

`{{ }}` sert à afficher le résultat d’une expression, tandis que `{% %}` sert à exécuter des instructions. [web:10]

```twig
<h1>Bonjour {{ user.name }}</h1>

{% if user.isAdmin %}
    <p>Vous êtes administrateur.</p>
{% endif %}
```

## Variables et expressions

Vous pouvez afficher des propriétés d’objet, des clés de tableau et des expressions :

```twig
{{ product.name }}
{{ product.price }}
{{ user.address.city }}

{{ 2 + 3 }}
{{ items|length }}
{{ user.name|upper }}
```

Exemple avec un tableau :

```twig
{% for item in items %}
    <li>{{ item }}</li>
{% endfor %}
```

## Conditions

### if / elseif / else

```twig
{% if score >= 90 %}
    <p>Excellent</p>
{% elseif score >= 70 %}
    <p>Bien</p>
{% else %}
    <p>À améliorer</p>
{% endif %}
```

### Tests

Les tests s’écrivent avec `is` :

```twig
{% if user is defined %}
    <p>Utilisateur défini.</p>
{% endif %}

{% if items is empty %}
    <p>Aucun élément.</p>
{% endif %}

{% if value is iterable %}
    <p>Valeur itérable.</p>
{% endif %}
```

## Boucles

### for

```twig
<ul>
{% for product in products %}
    <li>{{ product.name }} — {{ product.price }} €</li>
{% else %}
    <li>Aucun produit disponible.</li>
{% endfor %}
</ul>
```

La partie `{% else %}` s’affiche si la collection est vide.

### Variable loop

Dans une boucle, `loop` expose des informations utiles :

```twig
{% for product in products %}
    <p>{{ loop.index }} / {{ loop.length }} : {{ product.name }}</p>

    {% if loop.first %}
        <p>Premier élément</p>
    {% endif %}

    {% if loop.last %}
        <p>Dernier élément</p>
    {% endif %}
{% endfor %}
```

## Filtres

Les filtres modifient une variable ou une expression. Ils s’écrivent après une barre verticale `|` et peuvent être enchaînés. [web:1][web:11]

```twig
{{ name|upper }}
{{ price|number_format(2, ',', ' ') }}
{{ description|striptags|truncate(100) }}
{{ date|date('d/m/Y') }}
```

### Filtres courants

| Filtre | Exemple | Résultat |
|---|---|---|
| `upper` | `{{ 'bonjour'|upper }}` | `BONJOUR` |
| `lower` | `{{ 'BONJOUR'|lower }}` | `bonjour` |
| `capitalize` | `{{ 'bonjour'|capitalize }}` | `Bonjour` |
| `length` | `{{ items|length }}` | Nombre d’éléments |
| `default` | `{{ name|default('Anonyme') }}` | Valeur de remplacement |
| `date` | `{{ createdAt|date('d/m/Y') }}` | Date formatée |
| `escape` | `{{ html|escape }}` | Échappe le HTML |
| `raw` | `{{ content|raw }}` | Affiche le HTML sans échappement |
| `json_encode` | `{{ data|json_encode }}` | Convertit en JSON |
| `number_format` | `{{ total|number_format(2, ',', ' ') }}` | Nombre formaté |

Évitez `|raw` sauf si le contenu provient d’une source fiable : il désactive l’échappement automatique et peut ouvrir la porte à des failles XSS.

## Fonctions

Les fonctions génèrent du contenu et s’appellent avec des parenthèses. Elles peuvent recevoir des arguments. [web:1][web:11]

```twig
{{ max(1, 5) }}
{{ range(1, 5) }}
{{ date('now') }}
{{ include('partials/header.html.twig') }}
```

### Exemples utiles

```twig
{# Génère une suite de nombres #}
{% for i in range(1, 5) %}
    <span>{{ i }}</span>
{% endfor %}

{# Inclut un sous-template #}
{{ include('partials/card.html.twig', { product: product }) }}

{# Affiche une variable pour le débogage, en environnement de développement #}
{{ dump(user) }}
```

## Héritage de templates

L’héritage permet de définir une structure commune dans un template parent, puis de remplacer certaines zones dans les templates enfants.

### Template parent

`templates/base.html.twig`

```twig
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{% block title %}Mon site{% endblock %}</title>
</head>
<body>
    <header>
        {% include 'partials/navbar.html.twig' %}
    </header>

    <main>
        {% block content %}{% endblock %}
    </main>

    <footer>
        <p>© {{ "now"|date("Y") }} Mon site</p>
    </footer>
</body>
</html>
```

### Template enfant

`templates/home.html.twig`

```twig
{% extends 'base.html.twig' %}

{% block title %}Accueil{% endblock %}

{% block content %}
    <h1>Bienvenue</h1>
    <p>Voici la page d’accueil.</p>
{% endblock %}
```

Le mot-clé `extends` indique que le template enfant hérite du parent. Les blocs définis avec `block` peuvent ensuite être remplacés.

## Inclusion de templates

`include` insère un autre template et peut lui transmettre des variables :

```twig
{{ include('partials/product_card.html.twig', {
    product: product
}) }}
```

Dans `partials/product_card.html.twig` :

```twig
<article>
    <h2>{{ product.name }}</h2>
    <p>{{ product.price }} €</p>
</article>
```

## Macros

Les macros permettent de créer des composants réutilisables, similaires à des fonctions de rendu.

`macros/forms.html.twig`

```twig
{% macro input(name, label, type = 'text') %}
    <div>
        <label for="{{ name }}">{{ label }}</label>
        <input id="{{ name }}" name="{{ name }}" type="{{ type }}">
    </div>
{% endmacro %}
```

Utilisation :

```twig
{% import 'macros/forms.html.twig' as forms %}

{{ forms.input('email', 'Adresse e-mail', 'email') }}
```

## Contrôle de l’affichage

### Espaces et retours à la ligne

Twig permet de contrôler les espaces autour des balises Twig :

```twig
{% spaceless %}
    <div>
        <p>Contenu compact</p>
    </div>
{% endspaceless %}
```

Vous pouvez aussi utiliser les contrôles d’espacement :

```twig
{%- if condition -%}
    Contenu
{%- endif -%}
```

Le tiret `-` supprime les espaces ou retours à la ligne adjacents.

### Affichage conditionnel de HTML

```twig
{% if error %}
    <div class="alert alert-danger">
        {{ error }}
    </div>
{% endif %}
```

## Exemple complet

```twig
{% extends 'base.html.twig' %}

{% block title %}Liste des produits{% endblock %}

{% block content %}
    <h1>Nos produits</h1>

    {% if products is empty %}
        <p>Aucun produit n’est disponible.</p>
    {% else %}
        <ul>
            {% for product in products %}
                <li>
                    <strong>{{ product.name|capitalize }}</strong>
                    —
                    {{ product.price|number_format(2, ',', ' ') }} €

                    {% if product.isNew %}
                        <span class="badge">Nouveau</span>
                    {% endif %}
                </li>
            {% endfor %}
        </ul>
    {% endif %}
{% endblock %}
```

## Bonnes pratiques

- Gardez la logique métier complexe dans les contrôleurs ou services PHP, pas dans les templates.
- Utilisez l’échappement automatique ; évitez `|raw` sauf nécessité et contenu fiable.
- Factorisez les éléments répétitifs avec `include`, `block` ou `macro`.
- Nommez les templates de façon cohérente, par exemple `product/show.html.twig` et `product/_card.html.twig`.
- Utilisez `dump()` uniquement en développement, jamais en production.
- Préférez des filtres lisibles et évitez les expressions trop longues dans le HTML.

## Références officielles

- Documentation Twig : https://twig.symfony.com/doc/3.x/index.html [web:4]
- Twig pour les designers de templates : https://twig.symfony.com/doc/3.x/templates.html [web:1]
- Installation de Twig : https://twig.symfony.com/doc/3.x/installation.html [web:5]
- Templates dans Symfony : https://symfony.com/doc/current/templates.html [web:2]
