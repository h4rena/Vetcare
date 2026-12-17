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

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $id = CommandeModel::creer($data);

        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(['id' => $id], 201);
    }

    public static function modifier(string $id): void
    {
        $data = json_decode(Flight::request()->getBody(), true);

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $commandeId = (int) $id;

        if (CommandeModel::trouver($commandeId) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        CommandeModel::modifier($commandeId, $data);
        Reponse::ok(['message' => 'Commande modifiée']);
    }

    public static function supprimer(string $id): void
    {
        $commandeId = (int) $id;

        if (CommandeModel::trouver($commandeId) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        CommandeModel::supprimer($commandeId);
        Flight::response()->status(204);
    }
}
