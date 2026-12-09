<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\ConsultationModel;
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
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT, prenom TEXT, num TEXT, adresse TEXT)');
        $db->exec('CREATE TABLE race (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT)');
        $db->exec('CREATE TABLE type_animal (id INTEGER PRIMARY KEY AUTOINCREMENT, id_race INTEGER, libelle TEXT)');
        $db->exec('CREATE TABLE animal (id INTEGER PRIMARY KEY AUTOINCREMENT, id_type_animal INTEGER, nom TEXT, date_naissance TEXT, poids NUMERIC, sexe TEXT)');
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
                created_at TEXT NOT NULL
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
