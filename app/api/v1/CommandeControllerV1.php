<?php

use App\Model\CommandeModel;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = CommandeModel::lister();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        $commande = CommandeModel::trouver($id);

        if ($commande === null) {
            Flight::response()->status(404);
            Flight::json(['erreur' => 'Commande introuvable']);
            return;
        }

        Flight::json($commande);
    }
}
