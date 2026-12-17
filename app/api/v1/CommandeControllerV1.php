<?php

use App\Model\CommandeModel;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = CommandeModel::lister();
        Flight::json($liste);
    }

    public static function lire(string $id): void
    {
        $commande = CommandeModel::trouver((int) $id);

        if ($commande === null) {
        Reponse::erreur('Commande introuvable', 404);
        return;
    }

        Reponse::ok($commande);
    }
}
