<?php

use App\Model\CommandeModel;

class CommandeControllerV1
{
    // =========================
    // API JSON (/api/v1/commandes)
    // =========================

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

        $erreurs = CommandeModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreur('Données invalides', 400);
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

        $erreurs = CommandeModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreur('Données invalides', 400);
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

    // =========================
    // Pages web HTML (/commandes)
    // =========================

    public static function index(): void
    {
        $commandes = CommandeModel::lister();

        Flight::render('orders/index', [
            'items' => $commandes,
            'total' => count($commandes),
            'flash' => null,
        ]);
    }

    public static function showPage(string $id): void
    {
        $commande = CommandeModel::trouver((int) $id);

        if ($commande === null) {
            Flight::response()->status(404);
            Flight::render('errors/404');
            return;
        }

        Flight::render('orders/show', [
            'order' => $commande,
            'flash' => null,
        ]);
    }

    public static function create(): void
    {
        Flight::render('orders/form', [
            'values' => [
                'client' => '',
                'montant' => '',
                'statut' => 'en_attente',
                'date_cmd' => date('Y-m-d'),
            ],
            'errors' => [],
        ]);
    }

    public static function store(): void
    {
        $request = Flight::request();
        $data = [
            'client' => trim((string) ($request->data->client ?? '')),
            'montant' => $request->data->montant ?? 0,
            'statut' => trim((string) ($request->data->statut ?? 'en_attente')),
            'date_cmd' => trim((string) ($request->data->date_cmd ?? '')),
        ];

        $errors = CommandeModel::valider($data);
        $statutsAutorises = ['en_attente', 'payee', 'annulee'];
        if (!in_array($data['statut'], $statutsAutorises, true)) {
            $errors['statut'] = 'Statut invalide.';
        }
        if ($data['date_cmd'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date_cmd'])) {
            $errors['date_cmd'] = 'Date invalide (AAAA-MM-JJ).';
        }

        if ($errors !== []) {
            Flight::response()->status(422);
            Flight::render('orders/form', [
                'values' => $data,
                'errors' => $errors,
            ]);
            return;
        }

        $id = CommandeModel::creer($data);
        Flight::redirect('/commandes/' . $id);
    }
}
