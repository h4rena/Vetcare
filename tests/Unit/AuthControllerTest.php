<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Model\AuthModel;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AuthControllerTest extends TestCase
{
    public function testConnexionRendersTwigWithFlashAndDeconnecteFlag(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();

        $request = new Request();
        $request->query['deconnecte'] = '1';

        $app->expects($this->once())
            ->method('request')
            ->willReturn($request);

        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/connexion',
                $this->callback(static function (array $data): bool {
                    return isset($data['flash'], $data['deconnecte'])
                        && $data['flash']['type'] === 'success'
                        && $data['flash']['message'] === 'ok'
                        && $data['deconnecte'] === true;
                })
            );

        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('get')->with('flash')->willReturn([
            'type' => 'success',
            'message' => 'ok',
        ]);
        $session->expects($this->once())->method('delete')->with('flash');

        $model = $this->createMock(AuthModel::class);

        $controller = new AuthController($app, $model, $session);
        $controller->connexion();
    }

    public function testSuccessfulLoginSetsWelcomeFlashBeforeRedirecting(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'email' => 'lea@example.test',
            'mot_de_passe' => 'secret',
        ]);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/');

        $model = $this->createMock(AuthModel::class);
        $model->expects($this->once())
            ->method('findByEmail')
            ->with('lea@example.test')
            ->willReturn([
                'id' => 1,
                'nom' => 'Lea',
                'email' => 'lea@example.test',
                'role_id' => 2,
                'role' => 'utilisateur',
                'mot_de_passe' => password_hash('secret', PASSWORD_DEFAULT),
                'email_verified_at' => '2026-12-11 00:00:00',
            ]);
        $model->method('isEmailVerified')->willReturn(true);
        $session = $this->createSession();

        (new AuthController($app, $model, $session))->traiterConnexion();

        self::assertSame('success', $session->get('flash')['type']);
        self::assertSame('Lea', $session->get('user')['nom']);
    }

    public function testAdminLoginRedirectsToTheDashboard(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'email' => 'admin@example.test',
            'mot_de_passe' => 'secret',
        ]);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/dashboard');

        $model = $this->createMock(AuthModel::class);
        $model->method('findByEmail')->willReturn([
            'id' => 1,
            'nom' => 'Admin',
            'email' => 'admin@example.test',
            'role_id' => 1,
            'role' => 'admin',
            'mot_de_passe' => password_hash('secret', PASSWORD_DEFAULT),
            'email_verified_at' => '2026-12-11 00:00:00',
        ]);
        $model->method('isEmailVerified')->willReturn(true);
        $session = $this->createSession();

        (new AuthController($app, $model, $session))->traiterConnexion();

        self::assertSame('admin', $session->get('user')['role']);
    }

    public function testManagerLoginRedirectsToConsultationManagement(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'email' => 'gestion@example.test',
            'mot_de_passe' => 'secret',
        ]);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/consultations');

        $model = $this->createMock(AuthModel::class);
        $model->method('findByEmail')->willReturn([
            'id' => 2,
            'nom' => 'Gestion',
            'email' => 'gestion@example.test',
            'role_id' => 2,
            'role' => 'gestionnaire',
            'mot_de_passe' => password_hash('secret', PASSWORD_DEFAULT),
            'email_verified_at' => '2026-12-11 00:00:00',
        ]);
        $model->method('isEmailVerified')->willReturn(true);
        $session = $this->createSession();

        (new AuthController($app, $model, $session))->traiterConnexion();

        self::assertSame('gestionnaire', $session->get('user')['role']);
    }

    public function testReinitialiserRedirectsWhenTokenIsInvalid(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/mot-de-passe-oublie');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())
            ->method('set')
            ->with('flash', $this->callback(static function (array $flash): bool {
                return $flash['type'] === 'error'
                    && str_contains($flash['message'], 'invalide');
            }));

        $model = $this->createMock(AuthModel::class);
        $model->expects($this->once())
            ->method('findPasswordReset')
            ->with('bad-token')
            ->willReturn(null);

        $controller = new AuthController($app, $model, $session);
        $controller->reinitialiser('bad-token');
    }

    public function testPasswordResetRequestIsRateLimitedPerEmail(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection(['email' => 'lea@example.test']);
        $app->method('request')->willReturn($request);
        $app->expects($this->exactly(4))->method('redirect')->with('/mot-de-passe-oublie');

        $model = $this->createMock(AuthModel::class);
        $model->expects($this->exactly(3))->method('findByEmail')->with('lea@example.test')->willReturn([
            'id' => 7,
            'nom' => 'Lea',
            'email' => 'lea@example.test',
            'role_id' => 2,
            'mot_de_passe' => 'hash',
        ]);
        $model->expects($this->exactly(3))->method('createPasswordReset')->with(7)->willReturnOnConsecutiveCalls('t1', 't2', 't3');

        $session = $this->createSession();
        $controller = new AuthController($app, $model, $session);

        $controller->traiterMotDePasseOublie();
        $controller->traiterMotDePasseOublie();
        $controller->traiterMotDePasseOublie();
        $controller->traiterMotDePasseOublie(); // 4e demande: bloquee par limite

        self::assertSame('success', $session->get('flash')['type']);
    }

    public function testProfilRedirectsGuestsToLogin(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/connexion');

        $controller = new AuthController($app, $this->createMock(AuthModel::class), $this->createSession());
        $controller->profil();
    }

    public function testProfileRequestCannotChangeRoleAndEmailChangeRequiresConfirmation(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO role (id, libelle) VALUES (2, 'utilisateur')");
        $db->exec(
            "INSERT INTO user (id, role_id, nom, email, mot_de_passe, email_verified_at)
             VALUES (1, 2, 'Ancien', 'ancien@example.test', 'hash', '2026-12-11 00:00:00')"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'render', 'redirect'])
            ->getMock();

        $request = new Request();
        $request->method = 'POST';
        $request->data = new Collection([
            'nom' => 'Nouveau nom',
            'email' => 'nouveau@example.test',
            'role' => 'admin',
            'role_id' => '1',
            'csrf_token' => 'token',
        ]);
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn(new Response());
        $app->expects($this->once())->method('redirect')->with('/profil', 303);

        $session = $this->createSession();
        $session->set('profile_csrf', 'token');
        $session->set('user', [
            'id' => 1,
            'nom' => 'Ancien',
            'email' => 'ancien@example.test',
            'role_id' => 2,
            'role' => 'utilisateur',
        ]);

        (new AuthController($app, new AuthModel($db), $session))->traiterProfil();

        $row = $this->fetchUser($db);
        self::assertSame('Nouveau nom', $row['nom']);
        self::assertSame('ancien@example.test', $row['email']); // ancienne adresse conservee jusqu'a confirmation
        self::assertSame(2, (int) $row['role_id']);

        $sessionUser = $session->get('user');
        self::assertIsArray($sessionUser);
        self::assertSame(2, (int) $sessionUser['role_id']);
        self::assertSame('utilisateur', $sessionUser['role']);
        self::assertSame('ancien@example.test', $sessionUser['email']);

        $stmt = $db->query("SELECT new_email FROM email_verification WHERE user_id = 1 AND used_at IS NULL");
        $pending = $stmt === false ? false : $stmt->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($pending);
        self::assertSame('nouveau@example.test', $pending['new_email']);
    }

    public function testPasswordChangeRequiresTheCurrentPassword(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO role (id, libelle) VALUES (2, 'utilisateur')");
        $db->exec(
            "INSERT INTO user (id, role_id, nom, email, mot_de_passe, email_verified_at)
             VALUES (1, 2, 'Lea', 'lea@example.test', '" . password_hash('ancien-secret', PASSWORD_DEFAULT) . "', '2026-12-11 00:00:00')"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request', 'render', 'response'])
            ->getMock();

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid-token',
            'ancien_mot_de_passe' => 'mauvais-secret',
            'mot_de_passe' => 'nouveau-secret',
            'confirmation' => 'nouveau-secret',
        ]);
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn(new Response());
        $app->expects($this->never())->method('redirect');
        $app->expects($this->once())
            ->method('render')
            ->with('auth/profil', $this->callback(static function (array $data): bool {
                return isset($data['password_errors']['ancien_mot_de_passe'])
                    && str_contains($data['password_errors']['ancien_mot_de_passe'], 'incorrect');
            }));

        $session = $this->createSession();
        $session->set('profile_csrf', 'valid-token');
        $session->set('user', ['id' => 1, 'role_id' => 2, 'role' => 'utilisateur']);

        (new AuthController($app, new AuthModel($db), $session))->traiterMotDePasseProfil();

        $row = $this->fetchUser($db);
        self::assertTrue(password_verify('ancien-secret', (string) $row['mot_de_passe']));
    }

    public function testPasswordChangeUpdatesHashWhenCurrentPasswordIsValid(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO role (id, libelle) VALUES (2, 'utilisateur')");
        $db->exec(
            "INSERT INTO user (id, role_id, nom, email, mot_de_passe, email_verified_at)
             VALUES (1, 2, 'Lea', 'lea@example.test', '" . password_hash('ancien-secret', PASSWORD_DEFAULT) . "', '2026-12-11 00:00:00')"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid-token',
            'ancien_mot_de_passe' => 'ancien-secret',
            'mot_de_passe' => 'nouveau-secret',
            'confirmation' => 'nouveau-secret',
        ]);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/profil', 303);

        $session = $this->createSession();
        $session->set('profile_csrf', 'valid-token');
        $session->set('user', ['id' => 1, 'role_id' => 2, 'role' => 'utilisateur']);

        (new AuthController($app, new AuthModel($db), $session))->traiterMotDePasseProfil();

        $row = $this->fetchUser($db);
        self::assertTrue(password_verify('nouveau-secret', (string) $row['mot_de_passe']));
    }

    private function createSession(): Session
    {
        return new Session(['test_mode' => true, 'auto_commit' => false]);
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->exec(
            'CREATE TABLE user (
                id INTEGER PRIMARY KEY,
                role_id INTEGER,
                nom TEXT,
                email TEXT,
                mot_de_passe TEXT,
                email_verified_at TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE email_verification (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                new_email TEXT,
                token_hash TEXT NOT NULL,
                expires_at TEXT NOT NULL,
                used_at TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $db->exec(
            'CREATE TABLE password_reset (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                token_hash TEXT NOT NULL,
                expires_at TEXT NOT NULL,
                used_at TEXT
            )'
        );

        return $db;
    }

    /** @return array<string, mixed> */
    private function fetchUser(SimplePdo $db): array
    {
        $stmt = $db->query('SELECT nom, email, role_id, mot_de_passe, email_verified_at FROM user WHERE id = 1');
        if ($stmt === false) {
            throw new RuntimeException('Requête utilisateur impossible.');
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw new RuntimeException('Utilisateur introuvable.');
        }

        return $row;
    }
}
