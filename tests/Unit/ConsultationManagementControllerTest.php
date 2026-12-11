<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ConsultationManagementController;
use App\Model\ConsultationModel;
use App\Utils\ListQuery;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class ConsultationManagementControllerTest extends TestCase
{
    public function testIndexRendersFiltersCountsAndFlash(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $request = new Request();
        $request->query['status'] = 'demandée';
        $request->query['from'] = '2026-12-01';
        $request->query['to'] = '2026-12-31';
        $app->method('request')->willReturn($request);

        $counts = [
            ConsultationModel::STATUS_PENDING => 2,
            ConsultationModel::STATUS_CONFIRMED => 1,
            ConsultationModel::STATUS_CANCELLED => 0,
            ConsultationModel::STATUS_COMPLETED => 0,
        ];
        $result = [
            'items' => [['id' => 1, 'client_nom' => 'Martin']],
            'total' => 1,
            'page' => 1,
            'perPage' => 20,
            'pages' => 1,
            'q' => '',
            'sort' => 'date_souhaitee',
            'dir' => 'asc',
            'status' => 'demandée',
            'from' => '2026-12-01',
            'to' => '2026-12-31',
        ];

        $model = $this->createMock(ConsultationModel::class);
        $model->expects($this->once())
            ->method('getConsultations')
            ->with(
                $this->isInstanceOf(ListQuery::class),
                'demandée',
                '2026-12-01',
                '2026-12-31'
            )
            ->willReturn($result);
        $model->expects($this->once())->method('statusCounts')->willReturn($counts);

        $session = $this->createSession();
        $session->set('consultation_manage_flash', ['type' => 'success', 'message' => 'Demande confirmée.']);

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/manage_index', $this->callback(static function (array $data) use ($counts): bool {
                return $data['counts'] === $counts
                    && $data['total_all'] === 3
                    && $data['flash']['type'] === 'success'
                    && is_string($data['csrf_token']);
            }));

        (new ConsultationManagementController($app, $model, $session))->index();

        self::assertNull($session->get('consultation_manage_flash'));
    }

    public function testShowRendersTheDetail(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $consultation = ['id' => 7, 'status' => 'demandée', 'client_nom' => 'Martin'];
        $model = $this->createMock(ConsultationModel::class);
        $model->expects($this->once())->method('findDetailed')->with(7)->willReturn($consultation);

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/manage_show', $this->callback(static function (array $data) use ($consultation): bool {
                return $data['consultation'] === $consultation && is_string($data['csrf_token']);
            }));

        (new ConsultationManagementController($app, $model, $this->createSession()))->show('7');
    }

    public function testShowReturns404ForAnUnknownRequest(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response'])
            ->getMock();
        $response = new Response();
        $app->method('response')->willReturn($response);

        $model = $this->createMock(ConsultationModel::class);
        $model->method('findDetailed')->willReturn(null);

        $app->expects($this->once())->method('render')->with('errors/404');

        (new ConsultationManagementController($app, $model, $this->createSession()))->show('404');

        self::assertSame(404, $response->status());
    }

    public function testUpdateStatusRejectsAnInvalidCsrfToken(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection(['csrf_token' => 'wrong', 'action' => 'complete']);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/consultations/7', 303);

        $model = $this->createMock(ConsultationModel::class);
        $model->expects($this->never())->method('complete');

        $session = $this->createSession();
        $session->set('consultation_manage_csrf', 'expected');

        (new ConsultationManagementController($app, $model, $session))->updateStatus('7');

        self::assertSame('error', $session->get('consultation_manage_flash')['type']);
    }

    public function testUpdateStatusConfirmsWithAParsedAppointment(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid',
            'action' => 'confirm',
            'date_confirmee' => (new \DateTimeImmutable('+3 days'))->format('Y-m-d') . 'T14:30',
            'notes' => 'Prévoir une radio',
        ]);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/consultations/7', 303);

        $model = $this->createMock(ConsultationModel::class);
        $model->expects($this->once())
            ->method('confirm')
            ->with(
                7,
                $this->callback(static fn (string $date): bool => str_ends_with($date, ' 14:30:00')),
                'Prévoir une radio'
            )
            ->willReturn(true);

        $session = $this->createSession();
        $session->set('consultation_manage_csrf', 'valid');

        (new ConsultationManagementController($app, $model, $session))->updateStatus('7');

        self::assertSame('success', $session->get('consultation_manage_flash')['type']);
    }

    public function testUpdateStatusRejectsAPastAppointment(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid',
            'action' => 'confirm',
            'date_confirmee' => '2020-01-01T09:00',
        ]);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/consultations/7', 303);

        $model = $this->createMock(ConsultationModel::class);
        $model->expects($this->never())->method('confirm');

        $session = $this->createSession();
        $session->set('consultation_manage_csrf', 'valid');

        (new ConsultationManagementController($app, $model, $session))->updateStatus('7');

        self::assertSame('error', $session->get('consultation_manage_flash')['type']);
    }

    public function testUpdateStatusRequiresACancellationReason(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'valid',
            'action' => 'cancel',
            'motif_annulation' => '   ',
        ]);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/consultations/7', 303);

        $model = $this->createMock(ConsultationModel::class);
        $model->expects($this->never())->method('cancel');

        $session = $this->createSession();
        $session->set('consultation_manage_csrf', 'valid');

        (new ConsultationManagementController($app, $model, $session))->updateStatus('7');

        self::assertSame('error', $session->get('consultation_manage_flash')['type']);
    }

    public function testUpdateStatusCompletesAConfirmedConsultation(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection(['csrf_token' => 'valid', 'action' => 'complete']);
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/consultations/7', 303);

        $model = $this->createMock(ConsultationModel::class);
        $model->expects($this->once())->method('complete')->with(7)->willReturn(true);

        $session = $this->createSession();
        $session->set('consultation_manage_csrf', 'valid');

        (new ConsultationManagementController($app, $model, $session))->updateStatus('7');

        self::assertSame('success', $session->get('consultation_manage_flash')['type']);
    }

    private function createSession(): Session
    {
        return new Session(['test_mode' => true, 'auto_commit' => false]);
    }
}
