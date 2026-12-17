<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ApiNegotiationController;
use App\Utils\ApiVersionNegotiator;
use Flight;
use flight\database\SimplePdo;
use flight\Engine;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class ApiNegotiationControllerTestRequest
{
    public string $accept = '';

    /** @var Collection<string, mixed> */
    public Collection $query;

    public function __construct()
    {
        $this->query = new Collection([]);
    }

    public function header(string $name, string $default = ''): string
    {
        return $this->accept === '' ? $default : $this->accept;
    }

    public function getBody(): string
    {
        return '';
    }
}

final class ApiNegotiationControllerTestResponse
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

final class ApiNegotiationControllerTest extends TestCase
{
    /** @var array<mixed> */
    private array $payload = [];

    private int $code = 200;

    private ApiNegotiationControllerTestRequest $request;

    private ApiNegotiationControllerTestResponse $response;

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
        $insert->execute([
            ':client' => 'Rakoto',
            ':montant' => 15000,
            ':statut' => 'payee',
            ':date_cmd' => '2026-12-15',
        ]);

        $this->payload = [];
        $this->code = 200;
        $this->request = new ApiNegotiationControllerTestRequest();
        $this->response = new ApiNegotiationControllerTestResponse();

        $app = new Engine();
        $app->map('db', static function () use ($db): SimplePdo {
            return $db;
        });
        $app->map('request', function (): ApiNegotiationControllerTestRequest {
            return $this->request;
        });
        $app->map('response', function (): ApiNegotiationControllerTestResponse {
            return $this->response;
        });
        $app->map('json', function (array $data, int $code = 200): void {
            $this->payload = $data;
            $this->code = $code;
        });
        Flight::setEngine($app);
    }

    private function controller(): ApiNegotiationController
    {
        return new ApiNegotiationController(Flight::app(), new ApiVersionNegotiator());
    }

    public function testVendorV1ReturnsV1ShapeWithDeprecationHeaders(): void
    {
        $this->request->accept = 'application/vnd.vetcare.v1+json';

        $this->controller()->lister();

        self::assertSame(200, $this->code);
        self::assertSame(['id', 'client', 'montant', 'statut', 'date_cmd'], array_keys($this->payload[0] ?? []));
        self::assertSame('true', $this->response->headers['Deprecation'] ?? null);
        self::assertSame('Wed, 30 Jun 2027 23:59:59 GMT', $this->response->headers['Sunset'] ?? null);
    }

    public function testVendorV2ReturnsV2Envelope(): void
    {
        $this->request->accept = 'application/vnd.vetcare.v2+json';

        $this->controller()->lister();

        self::assertSame(200, $this->code);
        self::assertSame(['data', 'meta'], array_keys($this->payload));
        $data = $this->payload['data'] ?? null;
        self::assertIsArray($data);
        self::assertSame(['id', 'client', 'montant', 'statut', 'date_commande'], array_keys($data[0] ?? []));
        self::assertArrayNotHasKey('Deprecation', $this->response->headers);
    }

    public function testDefaultAcceptUsesStableV2(): void
    {
        $this->request->accept = '';

        $this->controller()->lire('1');

        self::assertSame(200, $this->code);
        self::assertSame(['data', 'meta'], array_keys($this->payload));
    }

    public function testUnsupportedAcceptReturns406(): void
    {
        $this->request->accept = 'application/vnd.vetcare.v9+json';

        $this->controller()->lister();

        self::assertSame(406, $this->code);
        $erreur = $this->payload['erreur'] ?? null;
        self::assertIsArray($erreur);
        self::assertSame('NOT_ACCEPTABLE', $erreur['code'] ?? null);
    }
}
