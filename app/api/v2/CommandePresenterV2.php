<?php

class CommandePresenterV2
{
    /**
     * @param array<string, mixed> $commande
     * @return array{
     *     id: int,
     *     client: mixed,
     *     montant: array{valeur: int, devise: string},
     *     statut: mixed,
     *     date_commande: mixed
     * }
     */
    public static function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],
            'client' => $commande['client'],
            'montant' => [
                'valeur' => (int) $commande['montant'],
                'devise' => 'MGA',
            ],
            'statut' => $commande['statut'],
            'date_commande' => $commande['date_cmd'],
        ];
    }
}