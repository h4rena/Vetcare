<?php

declare(strict_types=1);

namespace Tests\Unit;

use Flight;
use flight\database\SimplePdo;
use flight\Engine;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../app/api/v1/CommandeControllerV1.php';
require_once __DIR__ . '/../../app/api/Reponse.php';

final class CommandeControllerV1ContractRequest
{
    private string $body = '';

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): void
    {
        $this->body = $body;
    }
}

final class CommandeControllerV1ContractResponse
{
    /** @var array<string, string> */
    public array $headers = [];

    public function header(string $name, string $value): void
    {
        $this->headers[$name] = $value;
    }

    public function status(?int $code = null): void
    {
    }
}

/**
 * Golden contract: these assertions fail as soon as a v1 response field is
 * renamed, added, removed or reordered. Adapt them only with a breaking-change
 * decision, never to make a failing test pass.
 */
final class CommandeControllerV1ContractTest extends TestCase
{
    /** @var array<mixed> */
    private array $payload = [];

    private int $code = 200;

    private CommandeControllerV1ContractRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE commandes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client TEXT NOT NULL,
                montant INTEGER NOT NULL,
                statut TEXT NOT NULL,
                date_cmd TEXT NOT NULL
            )'
        );
        $insert = $db->prepare(
            'INSERT INTO commandes (client, montant, statut, date_cmd)
            VALUES (:client, :montant, :statut, :date_cmd)'
        );
        foreach ([
            ['Rakoto', 15000, 'payee', '2026-12-15'],
            ['Lala', 20000, 'en_attente', '2026-12-16'],
        ] as [$client, $montant, $statut, $date]) {
            $insert->execute([
                ':client' => $client,
                ':montant' => $montant,
                ':statut' => $statut,
                ':date_cmd' => $date,
            ]);
        }

        $this->payload = [];
        $this->code = 200;
        $this->request = new CommandeControllerV1ContractRequest();

        $app = new Engine();
        $app->map('db', static function () use ($db): SimplePdo {
            return $db;
        });
        $app->map('request', function (): CommandeControllerV1ContractRequest {
            return $this->request;
        });
        $app->map('response', static function (): CommandeControllerV1ContractResponse {
            return new CommandeControllerV1ContractResponse();
        });
        $app->map('json', function (array $data, int $code = 200): void {
            $this->payload = $data;
            $this->code = $code;
        });
        Flight::setEngine($app);
    }

    public function testListFieldsAreFrozen(): void
    {
        \CommandeControllerV1::lister();

        self::assertSame(200, $this->code);
        self::assertCount(2, $this->payload);

        $first = $this->payload[0] ?? null;
        if (!is_array($first)) {
            self::fail('La liste v1 doit contenir des objets JSON.');
        }

        self::assertSame(['id', 'client', 'montant', 'statut', 'date_cmd'], array_keys($first));
        self::assertEquals([
            'id' => 1,
            'client' => 'Rakoto',
            'montant' => 15000,
            'statut' => 'payee',
            'date_cmd' => '2026-12-15',
        ], $first);
    }

    public function testSingleCommandeFieldsAreFrozen(): void
    {
        \CommandeControllerV1::lire('1');

        self::assertSame(200, $this->code);
        self::assertSame(
            ['id', 'client', 'montant', 'statut', 'date_cmd'],
            array_keys($this->payload)
        );
        self::assertEquals([
            'id' => 1,
            'client' => 'Rakoto',
            'montant' => 15000,
            'statut' => 'payee',
            'date_cmd' => '2026-12-15',
        ], $this->payload);
    }

    public function testCreatePayloadIsOnlyAnId(): void
    {
        $this->request->setBody((string) json_encode([
            'client' => 'Miora',
            'montant' => 32000,
            'statut' => 'en_attente',
            'date_cmd' => '2026-12-15',
        ]));

        \CommandeControllerV1::creer();

        self::assertSame(201, $this->code);
        self::assertSame(['id'], array_keys($this->payload));
        self::assertSame(3, (int) ($this->payload['id'] ?? 0));
    }

    public function testUpdatePayloadIsOnlyAMessage(): void
    {
        $this->request->setBody((string) json_encode([
            'client' => 'Rakoto',
            'montant' => 18000,
            'statut' => 'payee',
            'date_cmd' => '2026-12-15',
        ]));

        \CommandeControllerV1::modifier('1');

        self::assertSame(200, $this->code);
        self::assertSame(['message' => 'Commande modifiée'], $this->payload);
    }

    public function testNotFoundAndValidationErrorsStaySingleMessages(): void
    {
        \CommandeControllerV1::lire('999');
        self::assertSame(404, $this->code);
        self::assertSame(['erreur' => 'Commande introuvable'], $this->payload);

        $this->request->setBody((string) json_encode([
            'client' => '',
            'montant' => -1,
            'statut' => 'en_attente',
            'date_cmd' => '2026-12-15',
        ]));
        \CommandeControllerV1::creer();

        self::assertSame(400, $this->code);
        self::assertSame(['erreur' => 'client : obligatoire'], $this->payload);
    }
}
