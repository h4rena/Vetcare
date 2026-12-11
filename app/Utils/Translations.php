<?php

declare(strict_types=1);

namespace App\Utils;

final class Translations
{
    /**
     * @return array<string, array<string, string>>
     */
    public static function messages(string $locale): array
    {
        if ($locale === 'mg') {
            return [
                'nav' => [
                    'home' => 'Fandraisana',
                    'dashboard' => 'Tabilao fitantanana',
                    'management' => 'Fitantanana',
                    'products' => 'Vokatra',
                    'cart' => 'Harona',
                    'consultations' => 'Fakan-kevitra',
                    'animals' => 'Biby',
                    'customers' => 'Mpanjifa',
                    'orders' => 'Kaomandy',
                    'requests' => 'Fangatahana',
                    'users' => 'Mpampiasa',
                    'stock' => 'Tahiry',
                    'trash' => 'Fako',
                    'profile' => 'Ny mombamomba ahy',
                    'preferences' => 'Safidy',
                    'login' => 'Hiditra',
                    'signup' => 'Hisoratra anarana',
                    'logout' => 'Hivoaka',
                ],
                'shop' => [
                    'title' => 'Ny vokatray',
                    'search' => 'Tadiavo',
                    'category' => 'Sokajy',
                    'filter' => 'Sivana',
                    'add_to_cart' => 'Ampidiro anaty harona',
                    'cart_title' => 'Ny haronako',
                    'empty_cart' => 'Foana ny haronao.',
                    'continue' => 'Tohizo ny fiantsenana',
                    'checkout' => 'Hamarino ny kaomandy',
                    'quantity' => 'Isany',
                    'subtotal' => 'Fitambarany',
                    'total' => 'Fitambarany rehetra',
                    'remove' => 'Esory',
                    'update' => 'Havaozy',
                    'checkout_title' => 'Ny mombamomba anao',
                    'name' => 'Anarana',
                    'first_name' => 'Fanampin’anarana',
                    'email' => 'Adiresy mailaka',
                    'phone' => 'Finday',
                    'address' => 'Adiresy fanaterana',
                    'confirm' => 'Hamafiso ny kaomandy',
                    'retry' => 'Andramo indray',
                    'checkout_intro_logged' => 'Avy amin’ny kaontinao ny anarana sy ny mailaka. Hamarino ny finday sy ny adiresy fanaterana.',
                    'checkout_intro_guest' => 'Ampidiro ny mombamomba anao mba hanomanan’ny toeram-pitsaboana ny kaomandy.',
                    'last_step' => 'Dingana farany',
                    'back_to_cart' => 'Hiverina any amin’ny harona',
                    'payment_note' => 'Hifanarahana amin’ny toeram-pitsaboana ny fandoavana rehefa voamarina ny kaomandy.',
                    'offline' => 'Tsy misy fifandraisana amin’ny tambajotra. Tsy very ny nampidirinao.',
                    'network_error' => 'Tsy voaray ny fangatahana noho ny olana amin’ny tambajotra. Tsy very ny nampidirinao.',
                ],
                'settings' => [
                    'title' => 'Safidin’ny mpampiasa',
                    'language' => 'Fiteny',
                    'notifications' => 'Alefaso ny fampandrenesana ao amin’ny dashboard',
                    'save' => 'Tehirizo ny safidy',
                    'saved' => 'Voatahiry ny safidinao.',
                ],
                'dashboard' => [
                    'low_stock' => 'Vokatra lany tahiry',
                    'late_orders' => 'Kaomandy tara',
                    'stock_link' => 'Jereo ny tahiry ambany',
                    'orders_link' => 'Jereo ny kaomandy tara',
                    'icon_stock' => '!',
                    'icon_orders' => '⏰',
                ],
            ];
        }

        return [
            'nav' => [
                'home' => 'Accueil',
                'dashboard' => 'Tableau de bord',
                'management' => 'Gestion',
                'products' => 'Produits',
                'cart' => 'Panier',
                'consultations' => 'Consultations',
                'animals' => 'Animaux',
                'customers' => 'Clients',
                'orders' => 'Commandes',
                'requests' => 'Demandes',
                'users' => 'Utilisateurs',
                'stock' => 'Stocks',
                'trash' => 'Corbeille',
                'profile' => 'Mon profil',
                'preferences' => 'Préférences',
                'login' => 'Connexion',
                'signup' => 'Inscription',
                'logout' => 'Déconnexion',
            ],
            'shop' => [
                'title' => 'Nos produits',
                'search' => 'Rechercher',
                'category' => 'Catégorie',
                'filter' => 'Filtrer',
                'add_to_cart' => 'Ajouter au panier',
                'cart_title' => 'Mon panier',
                'empty_cart' => 'Votre panier est vide.',
                'continue' => 'Continuer mes achats',
                'checkout' => 'Passer la commande',
                'quantity' => 'Quantité',
                'subtotal' => 'Sous-total',
                'total' => 'Total',
                'remove' => 'Retirer',
                'update' => 'Mettre à jour',
                'checkout_title' => 'Vos coordonnées',
                'name' => 'Nom',
                'first_name' => 'Prénom',
                'email' => 'Adresse e-mail',
                'phone' => 'Téléphone',
                'address' => 'Adresse de livraison',
                'confirm' => 'Confirmer la commande',
                'retry' => 'Réessayer',
                'checkout_intro_logged' => 'Votre nom et votre e-mail proviennent de votre compte. Vérifiez le téléphone et l’adresse de livraison.',
                'checkout_intro_guest' => 'Renseignez vos coordonnées pour que la clinique puisse préparer votre commande.',
                'last_step' => 'Dernière étape',
                'back_to_cart' => 'Retour au panier',
                'payment_note' => 'Le paiement sera organisé avec la clinique après validation de la commande.',
                'offline' => 'Vous êtes hors ligne. Votre saisie est conservée.',
                'network_error' => 'La requête a échoué à cause du réseau. Votre saisie est conservée.',
            ],
            'settings' => [
                'title' => 'Préférences utilisateur',
                'language' => 'Langue',
                'notifications' => 'Activer les alertes dans le tableau de bord',
                'save' => 'Enregistrer les préférences',
                'saved' => 'Vos préférences ont été enregistrées.',
            ],
            'dashboard' => [
                'low_stock' => 'Produits en stock bas',
                'late_orders' => 'Commandes en retard',
                'stock_link' => 'Voir les stocks bas',
                'orders_link' => 'Voir les commandes en retard',
                'icon_stock' => '!',
                'icon_orders' => '⏰',
            ],
        ];
    }
}
