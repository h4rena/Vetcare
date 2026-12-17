<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\CommandeModel;
use Flight;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;
use PHPUnit\Framework\TestCase;

final class CommandeModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $db = $this->createDatabase();
        $app = new Engine();
        $app->map('db', static function () use ($db): SimplePdo {
            return $db;
        });
        Flight::setEngine($app);
    }

    public function testCreerInsertsAndReturnsId(): void
    {
        $id = CommandeModel::creer([
            'client' => 'Rakoto',
            'montant' => 15000,
            'statut' => 'en_attente',
            'date_cmd' => '2026-12-15',
        ]);

        self::assertSame(1, $id);
        $commande = CommandeModel::trouver($id);
        self::assertNotNull($commande);
        self::assertSame('Rakoto', $commande['client']);
        self::assertSame(15000, (int) $commande['montant']);
    }

    public function testTrouverReturnsNullWhenMissing(): void
    {
        self::assertNull(CommandeModel::trouver(999));
    }

    public function testModifierUpdatesExistingAndReturnsFalseWhenMissing(): void
    {
        $id = CommandeModel::creer([
            'client' => 'Rakoto',
            'montant' => 15000,
            'statut' => 'en_attente',
            'date_cmd' => '2026-12-15',
        ]);

        $updated = CommandeModel::modifier($id, [
            'client' => 'Rakoto',
            'montant' => 18000,
            'statut' => 'payee',
            'date_cmd' => '2026-12-15',
        ]);

        self::assertTrue($updated);
        $commande = CommandeModel::trouver($id);
        self::assertNotNull($commande);
        self::assertSame(18000, (int) $commande['montant']);
        self::assertSame('payee', $commande['statut']);

        self::assertFalse(CommandeModel::modifier(999, [
            'client' => 'Rakoto',
            'montant' => 18000,
            'statut' => 'payee',
            'date_cmd' => '2026-12-15',
        ]));
    }

    public function testSupprimerDeletesExistingAndReturnsFalseWhenMissing(): void
    {
        $id = CommandeModel::creer([
            'client' => 'Rakoto',
            'montant' => 15000,
            'statut' => 'en_attente',
            'date_cmd' => '2026-12-15',
        ]);

        self::assertTrue(CommandeModel::supprimer($id));
        self::assertNull(CommandeModel::trouver($id));
        self::assertFalse(CommandeModel::supprimer($id));
    }

    public function testListerReturnsAllCommandes(): void
    {
        CommandeModel::creer([
            'client' => 'Rakoto',
            'montant' => 15000,
            'statut' => 'en_attente',
            'date_cmd' => '2026-12-15',
        ]);
        CommandeModel::creer([
            'client' => 'Lala',
            'montant' => 20000,
            'statut' => 'payee',
            'date_cmd' => '2026-12-16',
        ]);

        $commandes = CommandeModel::lister();

        self::assertCount(2, $commandes);
        self::assertSame('Rakoto', $commandes[0]['client']);
        self::assertSame('Lala', $commandes[1]['client']);
    }

    public function testListerFiltersByStatusAndCompterReturnsMatchingTotals(): void
    {
        CommandeModel::creer([
            'client' => 'Rakoto',
            'montant' => 15000,
            'statut' => 'en_attente',
            'date_cmd' => '2026-12-15',
        ]);
        CommandeModel::creer([
            'client' => 'Lala',
            'montant' => 20000,
            'statut' => 'payee',
            'date_cmd' => '2026-12-16',
        ]);
        CommandeModel::creer([
            'client' => 'Soa',
            'montant' => 25000,
            'statut' => 'payee',
            'date_cmd' => '2026-12-17',
        ]);

        $commandesPayees = CommandeModel::lister('payee');

        self::assertCount(2, $commandesPayees);
        self::assertSame('Lala', $commandesPayees[0]['client']);
        self::assertSame(3, CommandeModel::compter());
        self::assertSame(2, CommandeModel::compter('payee'));
        self::assertSame([], CommandeModel::lister("' OR 1=1 --"));
        self::assertSame(0, CommandeModel::compter("' OR 1=1 --"));
    }

    public function testListerAppliesLimitAndOffset(): void
    {
        foreach (['Rakoto', 'Lala', 'Soa'] as $client) {
            CommandeModel::creer([
                'client' => $client,
                'montant' => 15000,
                'statut' => 'en_attente',
                'date_cmd' => '2026-12-15',
            ]);
        }

        $commandes = CommandeModel::lister(null, 1, 1);

        self::assertCount(1, $commandes);
        self::assertSame('Lala', $commandes[0]['client']);
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE commandes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client TEXT NOT NULL,
                montant INTEGER NOT NULL,
                statut TEXT NOT NULL DEFAULT "en_attente",
                date_cmd TEXT NOT NULL
            )'
        );

        self::assertInstanceOf(PDO::class, $db);

        return $db;
    }
}
