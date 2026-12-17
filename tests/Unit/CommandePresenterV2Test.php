<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CommandePresenterV2Test extends TestCase
{
    public function testPresenterConvertsCommandeToV2Format(): void
    {
        require_once __DIR__ . '/../../app/api/v2/CommandePresenterV2.php';

        $commande = [
            'id' => '12',
            'client' => 'Rakoto',
            'montant' => '15000',
            'statut' => 'payee',
            'date_cmd' => '2026-12-15',
        ];

        self::assertSame([
            'id' => 12,
            'client' => 'Rakoto',
            'montant' => [
                'valeur' => 15000,
                'devise' => 'MGA',
            ],
            'statut' => 'payee',
            'date_commande' => '2026-12-15',
        ], \CommandePresenterV2::presenter($commande));
    }
}
