<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ConsultationController;
use App\Model\ConsultationModel;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class ConsultationControllerTest extends TestCase
{
    public function testCreateRendersThePublicForm(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $types = [['id' => 1, 'libelle' => 'Chien', 'race' => 'Canidés']];

        $model = $this->createMock(ConsultationModel::class);
        $model->expects($this->once())
            ->method('animalTypes')
            ->willReturn($types);

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/form', $this->callback(static function (array $data) use ($types): bool {
                return $data['animal_types'] === $types
                    && $data['values']['nom'] === ''
                    && $data['values']['animal_type'] === ''
                    && is_string($data['csrf_token'])
                    && $data['csrf_token'] !== ''
                    && $data['errors'] === [];
            }));

        (new ConsultationController($app, $model, $this->createSession()))->create();
    }

    public function testStoreRendersErrorsWithoutPersistingAnInvalidRequest(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'response'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid-token',
            'nom' => '',
        ]);
        $response = new Response();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);

        $session = $this->createSession();
        $session->set('consultation_form_csrf', 'valid-token');

        $model = $this->createMock(ConsultationModel::class);
        $model->method('animalTypes')->willReturn([]);
        $model->expects($this->never())->method('requestConsultation');

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/form', $this->callback(static function (array $data): bool {
                return isset($data['errors']['nom'], $data['errors']['animal_type'])
                    && isset($data['errors']['date_souhaitee'])
                    && $data['values']['nom'] === '';
            }));

        (new ConsultationController($app, $model, $session))->store();

        self::assertSame(422, $response->status());
    }

    public function testStoreRejectsAnInvalidCsrfToken(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'response'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'wrong-token',
        ]);
        $response = new Response();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);

        $session = $this->createSession();
        $session->set('consultation_form_csrf', 'expected-token');

        $model = $this->createMock(ConsultationModel::class);
        $model->method('animalTypes')->willReturn([]);
        $model->expects($this->never())->method('requestConsultation');

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/form', $this->callback(static function (array $data): bool {
                return isset($data['errors']['csrf_token']);
            }));

        (new ConsultationController($app, $model, $session))->store();

        self::assertSame(403, $response->status());
    }

    public function testStorePersistsAndRedirectsWithSeeOther(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid-token',
            'nom' => 'Martin',
            'prenom' => 'Lea',
            'num' => '01 02 03 04 05',
            'adresse' => 'Rue A',
            'animal_nom' => 'Rex',
            'animal_type' => '1',
            'animal_naissance' => '2020-05-01',
            'animal_poids' => '12.5',
            'animal_sexe' => 'M',
            'motif' => 'Vaccination',
            'date_souhaitee' => (new \DateTimeImmutable('+7 days'))->format('Y-m-d'),
        ]);
        $app->method('request')->willReturn($request);

        $session = $this->createSession();
        $session->set('consultation_form_csrf', 'valid-token');

        $model = $this->createMock(ConsultationModel::class);
        $model->method('animalTypes')->willReturn([]);
        $model->method('animalTypeExists')->with(1)->willReturn(true);
        $model->expects($this->once())
            ->method('requestConsultation')
            ->with($this->callback(static function (array $values): bool {
                return $values['nom'] === 'Martin'
                    && $values['prenom'] === 'Lea'
                    && $values['num'] === '01 02 03 04 05'
                    && $values['animal_nom'] === 'Rex'
                    && $values['animal_type'] === '1'
                    && $values['animal_sexe'] === 'M'
                    && $values['motif'] === 'Vaccination'
                    && $values['date_souhaitee'] !== '';
            }))
            ->willReturn(12);

        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations/merci', 303);

        (new ConsultationController($app, $model, $session))->store();

        self::assertNotNull($session->get('consultation_flash'));
    }

    public function testConfirmationRendersTheFlashMessage(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $session = $this->createSession();
        $session->set('consultation_flash', [
            'reference' => 12,
            'nom' => 'Lea Martin',
            'num' => '0102030405',
        ]);

        $model = $this->createMock(ConsultationModel::class);

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/confirmation', [
                'flash' => [
                    'reference' => 12,
                    'nom' => 'Lea Martin',
                    'num' => '0102030405',
                ],
            ]);

        (new ConsultationController($app, $model, $session))->confirmation();
    }

    public function testConfirmationRedirectsToTheFormWithoutFlash(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();

        $model = $this->createMock(ConsultationModel::class);

        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations', 303);

        (new ConsultationController($app, $model, $this->createSession()))->confirmation();
    }

    public function testSuiviRendersTheLookupForm(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/suivi', $this->callback(static function (array $data): bool {
                return $data['values'] === ['reference' => '', 'num' => '']
                    && $data['errors'] === []
                    && $data['result'] === null
                    && is_string($data['csrf_token']);
            }));

        (new ConsultationController($app, $this->createMock(ConsultationModel::class), $this->createSession()))->suivi();
    }

    public function testLookupRendersTheMatchingRequest(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid-token',
            'reference' => '12',
            'num' => '01 02 03 04 05',
        ]);
        $app->method('request')->willReturn($request);

        $session = $this->createSession();
        $session->set('consultation_form_csrf', 'valid-token');

        $result = ['id' => 12, 'status' => 'confirmée', 'animal_nom' => 'Rex'];
        $model = $this->createMock(ConsultationModel::class);
        $model->expects($this->once())
            ->method('findForCustomer')
            ->with(12, '0102030405')
            ->willReturn($result);

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/suivi', $this->callback(static function (array $data) use ($result): bool {
                return $data['result'] === $result && $data['errors'] === [];
            }));

        (new ConsultationController($app, $model, $session))->lookup();
    }

    public function testLookupRejectsAnInvalidCsrfToken(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'response'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'wrong-token',
            'reference' => '12',
            'num' => '0102030405',
        ]);
        $response = new Response();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);

        $session = $this->createSession();
        $session->set('consultation_form_csrf', 'expected-token');

        $model = $this->createMock(ConsultationModel::class);
        $model->expects($this->never())->method('findForCustomer');

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/suivi', $this->callback(static function (array $data): bool {
                return isset($data['errors']['csrf_token']);
            }));

        (new ConsultationController($app, $model, $session))->lookup();

        self::assertSame(403, $response->status());
    }

    private function createSession(): Session
    {
        return new Session(['test_mode' => true, 'auto_commit' => false]);
    }
}
