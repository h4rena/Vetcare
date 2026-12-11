<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\ConsultationModel;
use App\Utils\ListQuery;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class ConsultationModelTest extends TestCase
{
    public function testAnimalTypesReturnsSeededTypes(): void
    {
        $model = new ConsultationModel($this->createDatabase());

        $types = $model->animalTypes();

        self::assertCount(2, $types);
        self::assertSame(['Chien', 'Chat'], array_column($types, 'libelle'));
        self::assertTrue($model->animalTypeExists(1));
        self::assertFalse($model->animalTypeExists(999));
    }

    public function testRequestConsultationCreatesCustomerAnimalAndRequest(): void
    {
        $db = $this->createDatabase();
        $model = new ConsultationModel($db);

        $id = $model->requestConsultation($this->values());

        self::assertSame(1, $id);
        self::assertSame(1, $this->rowCount($db, 'customer'));
        self::assertSame(1, $this->rowCount($db, 'animal'));
        self::assertSame(1, $this->rowCount($db, 'animal_customer'));
        self::assertSame(1, $this->rowCount($db, 'consultation'));

        $customer = $this->first($db, 'SELECT nom, prenom, num, adresse FROM customer');
        self::assertSame('Martin', $customer['nom']);
        self::assertSame('0102030405', $customer['num']);

        $consultation = $this->first($db, 'SELECT status, motif, date_souhaitee FROM consultation');
        self::assertSame(ConsultationModel::STATUS_PENDING, $consultation['status']);
        self::assertSame('Vaccination', $consultation['motif']);
    }

    public function testRequestConsultationReusesCustomerAndAnimalForSamePhone(): void
    {
        $db = $this->createDatabase();
        $model = new ConsultationModel($db);

        $model->requestConsultation($this->values());
        $model->requestConsultation($this->values(['num' => '01 02 03 04 05']));

        self::assertSame(1, $this->rowCount($db, 'customer'));
        self::assertSame(1, $this->rowCount($db, 'animal'));
        self::assertSame(2, $this->rowCount($db, 'consultation'));
    }

    public function testRequestConsultationCreatesASecondAnimalWhenNameDiffers(): void
    {
        $db = $this->createDatabase();
        $model = new ConsultationModel($db);

        $model->requestConsultation($this->values());
        $model->requestConsultation($this->values(['animal_nom' => 'Minou', 'animal_sexe' => 'F']));

        self::assertSame(1, $this->rowCount($db, 'customer'));
        self::assertSame(2, $this->rowCount($db, 'animal'));
        self::assertSame(2, $this->rowCount($db, 'animal_customer'));
    }

    public function testGetConsultationsJoinsCustomerAndAnimalAndFiltersByStatus(): void
    {
        $db = $this->createDatabase();
        $this->seedConsultations($db);
        $model = new ConsultationModel($db);

        $query = new ListQuery(['status' => 'demandée', 'page' => '1'], ConsultationModel::allowedSorts(), 'date_souhaitee', 'asc');
        $result = $model->getConsultations($query, 'demandée');

        self::assertSame(2, $result['total']);
        self::assertSame('demandée', $result['status']);
        self::assertSame('Martin', $result['items'][0]['client_nom']);
        self::assertSame('Minou', $result['items'][0]['animal_nom']);
        self::assertSame('Chat', $result['items'][0]['type_animal']);
        self::assertSame('Félidés', $result['items'][0]['race']);

        $search = new ListQuery(['q' => 'Perte'], ConsultationModel::allowedSorts(), 'date_souhaitee', 'asc');
        $filtered = $model->getConsultations($search);

        self::assertSame(1, $filtered['total']);
        self::assertSame('Minou', $filtered['items'][0]['animal_nom']);
    }

    public function testStatusCountsAndPendingCountReflectTheData(): void
    {
        $db = $this->createDatabase();
        $this->seedConsultations($db);
        $model = new ConsultationModel($db);

        $counts = $model->statusCounts();

        self::assertSame(2, $counts[ConsultationModel::STATUS_PENDING]);
        self::assertSame(1, $counts[ConsultationModel::STATUS_CONFIRMED]);
        self::assertSame(1, $counts[ConsultationModel::STATUS_CANCELLED]);
        self::assertSame(0, $counts[ConsultationModel::STATUS_COMPLETED]);
        self::assertSame(2, $model->pendingCount());
    }

    public function testWorkflowTransitionsRespectTheCurrentStatus(): void
    {
        $db = $this->createDatabase();
        $this->seedConsultations($db);
        $model = new ConsultationModel($db);

        self::assertTrue($model->confirm(1, '2027-01-10 09:30:00', 'Prévoir une radio'));
        $confirmed = $this->first($db, 'SELECT status, date_confirmee, notes FROM consultation WHERE id = 1');
        self::assertSame(ConsultationModel::STATUS_CONFIRMED, $confirmed['status']);
        self::assertSame('2027-01-10 09:30:00', $confirmed['date_confirmee']);
        self::assertSame('Prévoir une radio', $confirmed['notes']);
        self::assertFalse($model->confirm(1, '2027-01-11 09:30:00'));

        self::assertTrue($model->complete(1));
        self::assertFalse($model->complete(1));
        self::assertSame(ConsultationModel::STATUS_COMPLETED, $this->first($db, 'SELECT status FROM consultation WHERE id = 1')['status']);

        self::assertTrue($model->cancel(2, 'Client indisponible'));
        $cancelled = $this->first($db, 'SELECT status, motif_annulation FROM consultation WHERE id = 2');
        self::assertSame(ConsultationModel::STATUS_CANCELLED, $cancelled['status']);
        self::assertSame('Client indisponible', $cancelled['motif_annulation']);
        self::assertFalse($model->cancel(2, 'Déjà annulée'));
    }

    public function testFindForCustomerMatchesThePhoneIgnoringFormatting(): void
    {
        $db = $this->createDatabase();
        $this->seedConsultations($db);
        $model = new ConsultationModel($db);

        $found = $model->findForCustomer(1, '01 02 03 04 05');
        self::assertNotNull($found);
        self::assertSame('Rex', $found['animal_nom']);
        self::assertSame(ConsultationModel::STATUS_PENDING, $found['status']);

        self::assertNull($model->findForCustomer(1, '09 99 99 99 99'));
        self::assertNull($model->findForCustomer(999, '0102030405'));
    }

    private function seedConsultations(SimplePdo $db): void
    {
        $db->exec("INSERT INTO customer (id, nom, prenom, num, adresse) VALUES (1, 'Martin', 'Lea', '0102030405', 'Rue A')");
        $db->exec("INSERT INTO animal (id, id_type_animal, nom, date_naissance, poids, sexe) VALUES (1, 1, 'Rex', '2020-05-01', 12.5, 'M')");
        $db->exec("INSERT INTO animal (id, id_type_animal, nom, date_naissance, poids, sexe) VALUES (2, 2, 'Minou', '2021-01-01', 4.0, 'F')");
        $db->exec("INSERT INTO animal_customer (id_animal, id_customer) VALUES (1, 1), (2, 1)");
        $db->exec(
            "INSERT INTO consultation (id, id_customer, id_animal, date_souhaitee, motif, status, created_at) VALUES"
            . " (1, 1, 1, '2026-12-20', 'Vaccination', 'demandée', '2026-12-11 09:00:00'),"
            . " (2, 1, 2, '2026-12-18', 'Perte d''appétit', 'demandée', '2026-12-11 10:00:00'),"
            . " (3, 1, 1, '2026-12-15', 'Contrôle', 'confirmée', '2026-12-09 09:00:00'),"
            . " (4, 1, 2, '2026-12-10', 'Toux', 'annulée', '2026-12-08 09:00:00')"
        );
    }

    /**
     * @param array<string, string> $overrides
     * @return array{
     *   nom: string, prenom: string, num: string, adresse: string,
     *   animal_nom: string, animal_type: string, animal_naissance: string,
     *   animal_poids: string, animal_sexe: string,
     *   motif: string, date_souhaitee: string
     * }
     */
    private function values(array $overrides = []): array
    {
        /** @var array{
         *   nom: string, prenom: string, num: string, adresse: string,
         *   animal_nom: string, animal_type: string, animal_naissance: string,
         *   animal_poids: string, animal_sexe: string,
         *   motif: string, date_souhaitee: string
         * } $values
         */
        $values = array_merge([
            'nom' => 'Martin',
            'prenom' => 'Lea',
            'num' => '0102030405',
            'adresse' => 'Rue A',
            'animal_nom' => 'Rex',
            'animal_type' => '1',
            'animal_naissance' => '2020-05-01',
            'animal_poids' => '12.5',
            'animal_sexe' => 'M',
            'motif' => 'Vaccination',
            'date_souhaitee' => (new \DateTimeImmutable('+7 days'))->format('Y-m-d'),
        ], $overrides);

        return $values;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT, prenom TEXT, num TEXT, adresse TEXT, deleted_at TEXT)');
        $db->exec('CREATE TABLE race (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT)');
        $db->exec('CREATE TABLE type_animal (id INTEGER PRIMARY KEY AUTOINCREMENT, id_race INTEGER, libelle TEXT)');
        $db->exec('CREATE TABLE animal (id INTEGER PRIMARY KEY AUTOINCREMENT, id_type_animal INTEGER, nom TEXT, date_naissance TEXT, poids NUMERIC, sexe TEXT, deleted_at TEXT)');
        $db->exec('CREATE TABLE animal_customer (id INTEGER PRIMARY KEY AUTOINCREMENT, id_animal INTEGER, id_customer INTEGER)');
        $db->exec(
            "CREATE TABLE consultation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_customer INTEGER NOT NULL,
                id_animal INTEGER NOT NULL,
                date_souhaitee TEXT NOT NULL,
                motif TEXT NOT NULL,
                status TEXT NOT NULL,
                notes TEXT,
                created_at TEXT NOT NULL,
                date_confirmee TEXT,
                motif_annulation TEXT
            )"
        );
        $db->exec("INSERT INTO race (id, libelle) VALUES (1, 'Canidés'), (2, 'Félidés')");
        $db->exec("INSERT INTO type_animal (id, id_race, libelle) VALUES (1, 1, 'Chien'), (2, 2, 'Chat')");

        return $db;
    }

    /** @return array<string, mixed> */
    private function first(SimplePdo $db, string $sql): array
    {
        $statement = $db->prepare($sql);
        $statement->execute();
        /** @var array<string, mixed>|false $row */
        $row = $statement->fetch();

        self::assertIsArray($row);

        return $row;
    }

    private function rowCount(SimplePdo $db, string $table): int
    {
        $statement = $db->prepare('SELECT COUNT(*) FROM ' . $table);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }
}
