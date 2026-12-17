<?php

declare(strict_types=1);

namespace Tests\Unit;

use Flight;
use flight\database\SimplePdo;
use flight\Engine;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class CommandeControllerV2TestRequest
{
    public Collection $query;

    private string $body = '';

    public function __construct()
    {
        $this->query = new Collection([]);
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): void
    {
        $this->body = $body;
    }
}

final class CommandeControllerV2TestResponse
{
    public function header(string $name, string $value): void
    {
    }
}

final class CommandeControllerV2Test extends TestCase
{
    /** @var array<string, mixed>|null */
    private ?array $responseData = null;

    private int $responseCode = 200;

    private CommandeControllerV2TestRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        require_once __DIR__ . '/../../app/api/v2/CommandeControllerV2.php';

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
            ['Soa', 25000, 'payee', '2026-12-17'],
        ] as [$client, $montant, $statut, $date]) {
            $insert->execute([
                ':client' => $client,
                ':montant' => $montant,
                ':statut' => $statut,
                ':date_cmd' => $date,
            ]);
        }

        $this->request = new CommandeControllerV2TestRequest();
        $this->request->query = new Collection([
            'page' => '2',
            'limite' => '1',
            'statut' => 'payee',
        ]);

        $app = new Engine();
        $app->map('db', static function () use ($db): SimplePdo {
            return $db;
        });
        $app->map('request', function (): CommandeControllerV2TestRequest {
            return $this->request;
        });
        $app->map('response', static function (): CommandeControllerV2TestResponse {
            return new CommandeControllerV2TestResponse();
        });
        $app->map('json', function (array $data, int $code = 200): void {
            $this->responseData = $data;
            $this->responseCode = $code;
        });
        Flight::setEngine($app);
    }

    public function testListerReturnsPaginatedAndFilteredV2Envelope(): void
    {
        \CommandeControllerV2::lister();

        self::assertSame([
            'data' => [[
                'id' => 3,
                'client' => 'Soa',
                'montant' => [
                    'valeur' => 25000,
                    'devise' => 'MGA',
                ],
                'statut' => 'payee',
                'date_commande' => '2026-12-17',
            ]],
            'meta' => [
                'page' => 2,
                'limite' => 1,
                'total' => 2,
            ],
        ], $this->responseData);
    }

    public function testCreerConvertsV2FieldsToModelFields(): void
    {
        $this->request->setBody((string) json_encode([
            'client' => 'Miora',
            'montant' => [
                'valeur' => 32000,
                'devise' => 'MGA',
            ],
            'statut' => 'payee',
            'date_commande' => '2026-12-17',
        ]));

        \CommandeControllerV2::creer();

        self::assertSame(201, $this->responseCode);
        self::assertEquals([
            'data' => [
                'id' => 4,
                'client' => 'Miora',
                'montant' => [
                    'valeur' => 32000,
                    'devise' => 'MGA',
                ],
                'statut' => 'payee',
                'date_commande' => '2026-12-17',
            ],
            'meta' => (object) [],
        ], $this->responseData);
    }

    public function testValidationErrorsUseV2ErrorFormatAndFieldNames(): void
    {
        $this->request->setBody((string) json_encode([
            'client' => '',
            'montant' => [
                'valeur' => -10,
                'devise' => 'XXX',
            ],
            'statut' => 'invalide',
            'date_commande' => 'invalid',
        ]));

        \CommandeControllerV2::creer();

        self::assertSame(400, $this->responseCode);
        $erreur = $this->responseData['erreur'] ?? null;
        self::assertIsArray($erreur);
        self::assertSame('VALIDATION', $erreur['code']);
        self::assertIsObject($erreur['champs']);
        $champs = (array) $erreur['champs'];
        self::assertArrayHasKey('client', $champs);
        self::assertArrayHasKey('montant', $champs);
        self::assertArrayHasKey('statut', $champs);
        self::assertArrayHasKey('date_commande', $champs);
    }
}
