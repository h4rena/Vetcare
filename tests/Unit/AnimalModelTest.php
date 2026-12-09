<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AnimalModel;
use App\Utils\ListQuery;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class AnimalModelTest extends TestCase
{
    public function testListSearchesAnimalAndOwnerAndReturnsEveryOwner(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO customer (id, nom, prenom) VALUES (1, 'Martin', 'Lea'), (2, 'Dupont', 'Sam')");
        $db->exec("INSERT INTO animal (id, id_type_animal, nom, date_naissance, poids, sexe) VALUES (1, 1, 'Milo', '2022-01-01', 4.5, 'M')");
        $db->exec('INSERT INTO animal_customer (id_animal, id_customer) VALUES (1, 1), (1, 2)');

        $query = new ListQuery(['q' => 'Sam'], AnimalModel::allowedSorts());
        $result = (new AnimalModel($db))->getAnimals($query);

        self::assertSame(1, $result['total']);
        self::assertSame(['Sam Dupont', 'Lea Martin'], array_map(
            static fn (array $owner): string => $owner['prenom'] . ' ' . $owner['nom'],
            $result['items'][0]['owners']
        ));
    }

    public function testSoftDeleteHidesAnimalAndPermanentDeleteBlocksRelations(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO animal (id, id_type_animal, nom, date_naissance, poids, sexe) VALUES (1, 1, 'Milo', '2022-01-01', 4.5, 'M')");
        $db->exec("INSERT INTO customer (id, nom, prenom) VALUES (1, 'Martin', 'Lea')");
        $db->exec('INSERT INTO animal_customer (id_animal, id_customer) VALUES (1, 1)');
        $model = new AnimalModel($db);

        self::assertSame('has_relations', $model->hardDelete(1));
        self::assertTrue($model->softDelete(1));
        self::assertSame(0, $model->getAnimals(new ListQuery([], AnimalModel::allowedSorts()))['total']);
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, deleted_at TEXT)');
        $db->exec('CREATE TABLE race (id INTEGER PRIMARY KEY, libelle TEXT)');
        $db->exec('CREATE TABLE type_animal (id INTEGER PRIMARY KEY, id_race INTEGER, libelle TEXT)');
        $db->exec('CREATE TABLE animal (id INTEGER PRIMARY KEY, id_type_animal INTEGER, nom TEXT, date_naissance TEXT, poids NUMERIC, sexe TEXT, deleted_at TEXT)');
        $db->exec('CREATE TABLE animal_customer (id INTEGER PRIMARY KEY, id_animal INTEGER, id_customer INTEGER)');
        $db->exec('CREATE TABLE consultation (id INTEGER PRIMARY KEY, id_animal INTEGER)');
        $db->exec("INSERT INTO race (id, libelle) VALUES (1, 'Félidés')");
        $db->exec("INSERT INTO type_animal (id, id_race, libelle) VALUES (1, 1, 'Chat')");

        return $db;
    }
}
