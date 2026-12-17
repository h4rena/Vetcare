<?php

use App\Model\CommandeModel;
use App\Utils\ListQuery;

require_once __DIR__ . '/CommandePresenterV2.php';

class CommandeControllerV2
{
    public static function lister(): void
    {
        $query = ListQuery::fromRequest(
            Flight::request()->query,
            [],
            'id',
            'asc'
        );
        $limite = max(1, min(50, $query->int('limite', 10)));
        $statut = $query->string('statut');
        $statut = $statut === '' ? null : $statut;
        if ($statut !== null && !in_array($statut, ['en_attente', 'payee', 'annulee'], true)) {
            self::erreur('VALIDATION', 'Paramètres invalides.', ['statut' => 'Statut non autorisé.'], 400);
            return;
        }
        $decalage = ($query->page - 1) * $limite;

        $commandes = CommandeModel::lister($statut, $limite, $decalage);
        $total = CommandeModel::compter($statut);

        Flight::json([
            'data' => array_map(
                [CommandePresenterV2::class, 'presenter'],
                $commandes
            ),
            'meta' => [
                'page' => $query->page,
                'limite' => $limite,
                'total' => $total,
            ],
        ]);
    }

    public static function lire(string $id): void
    {
        $commande = CommandeModel::trouver((int) $id);
        if ($commande === null) {
            self::erreur('NOT_FOUND', 'Commande introuvable.', [], 404);
            return;
        }

        Flight::json([
            'data' => CommandePresenterV2::presenter($commande),
            'meta' => (object) [],
        ]);
    }

    public static function creer(): void
    {
        $data = self::lireCorps();
        if ($data === null) {
            self::erreur('JSON_INVALIDE', 'Le corps doit contenir un objet JSON valide.', [], 400);
            return;
        }

        [$commande, $erreursFormat] = self::convertirEntree($data);
        $erreurs = array_merge(CommandeModel::valider($commande), $erreursFormat);
        if ($erreurs !== []) {
            self::erreur('VALIDATION', 'Les données de la commande sont invalides.', self::nomsChampsV2($erreurs), 400);
            return;
        }

        $id = CommandeModel::creer($commande);
        $created = CommandeModel::trouver($id);
        if ($created === null) {
            throw new \RuntimeException('Created commande could not be loaded.');
        }

        Flight::response()->header('Location', "/api/v2/commandes/$id");
        Flight::json([
            'data' => CommandePresenterV2::presenter($created),
            'meta' => (object) [],
        ], 201);
    }

    public static function modifier(string $id): void
    {
        $commandeId = (int) $id;
        if (CommandeModel::trouver($commandeId) === null) {
            self::erreur('NOT_FOUND', 'Commande introuvable.', [], 404);
            return;
        }

        $data = self::lireCorps();
        if ($data === null) {
            self::erreur('JSON_INVALIDE', 'Le corps doit contenir un objet JSON valide.', [], 400);
            return;
        }

        [$commande, $erreursFormat] = self::convertirEntree($data);
        $erreurs = array_merge(CommandeModel::valider($commande), $erreursFormat);
        if ($erreurs !== []) {
            self::erreur('VALIDATION', 'Les données de la commande sont invalides.', self::nomsChampsV2($erreurs), 400);
            return;
        }

        CommandeModel::modifier($commandeId, $commande);
        $commande['id'] = $commandeId;

        Flight::json([
            'data' => CommandePresenterV2::presenter($commande),
            'meta' => (object) [],
        ]);
    }

    public static function supprimer(string $id): void
    {
        $commandeId = (int) $id;
        if (CommandeModel::trouver($commandeId) === null) {
            self::erreur('NOT_FOUND', 'Commande introuvable.', [], 404);
            return;
        }

        CommandeModel::supprimer($commandeId);
        Flight::response()->status(204);
    }

    /** @return array<string, mixed>|null */
    private static function lireCorps(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);

        return is_array($data) ? $data : null;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private static function convertirEntree(array $data): array
    {
        $erreurs = [];
        $montant = $data['montant'] ?? null;
        if (
            !is_array($montant)
            || !array_key_exists('valeur', $montant)
            || !array_key_exists('devise', $montant)
        ) {
            $erreurs['montant'] = 'Format {valeur, devise} attendu.';
            $data['montant'] = null;
        } else {
            if ($montant['devise'] !== 'MGA') {
                $erreurs['montant'] = 'La devise doit être MGA.';
            }
            $data['montant'] = $montant['valeur'];
        }

        $data['date_cmd'] = $data['date_commande'] ?? null;
        unset($data['date_commande']);

        return [$data, $erreurs];
    }

    /**
     * @param array<string, string> $erreurs
     * @return array<string, string>
     */
    private static function nomsChampsV2(array $erreurs): array
    {
        if (isset($erreurs['date_cmd'])) {
            $erreurs['date_commande'] = $erreurs['date_cmd'];
            unset($erreurs['date_cmd']);
        }

        return $erreurs;
    }

    /**
     * @param array<string, string> $champs
     */
    private static function erreur(string $code, string $message, array $champs, int $httpCode): void
    {
        Flight::json([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => (object) $champs,
            ],
        ], $httpCode);
    }
}