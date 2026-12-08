<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\CustomerModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class CustomerModelTest extends TestCase
{
    public function testDetailReturnsCustomerAndRelatedAnimalsAndOrders(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO customer (id, nom, prenom, num, adresse) VALUES (1, 'Martin', 'Lea', '0123', 'Rue A')");
        $db->exec("INSERT INTO race (id, libelle) VALUES (1, 'Chat')");
        $db->exec("INSERT INTO type_animal (id, id_race, libelle) VALUES (1, 1, 'Felins')");
        $db->exec("INSERT INTO animal (id, id_type_animal, nom, date_naissance, poids, sexe) VALUES (1, 1, 'Milo', '2022-01-01', 4.5, 'M')");
        $db->exec('INSERT INTO animal_customer (id_animal, id_customer) VALUES (1, 1)');
        $db->exec("INSERT INTO orders (id, id_customer, date_commande, status) VALUES (1, 1, '2026-12-01', 'en cours')");

        $detail = (new CustomerModel($db))->detail(1);

        self::assertNotNull($detail);
        self::assertSame('Martin', $detail['customer']['nom']);
        self::assertSame('Milo', $detail['animals'][0]['nom']);
        self::assertSame('Chat', $detail['animals'][0]['race']);
        self::assertSame('en cours', $detail['orders'][0]['status']);
    }

    public function testDetailReturnsNullForUnknownCustomer(): void
    {
        $detail = (new CustomerModel($this->createDatabase()))->detail(999);

        self::assertNull($detail);
    }

    public function testCreateAndUpdateCustomer(): void
    {
        $model = new CustomerModel($this->createDatabase());
        $values = ['nom' => 'Martin', 'prenom' => 'Lea', 'num' => '0123', 'adresse' => 'Rue A'];

        $id = $model->create($values);
        self::assertSame(1, $id);

        $values['adresse'] = 'Rue B';
        $model->update($id, $values);

        $customer = $model->findById($id);
        self::assertNotNull($customer);
        self::assertSame('Rue B', $customer['adresse']);
    }

    public function testDeleteIfUnlinkedRemovesCustomer(): void
    {
        $db = $this->createDatabase();
        $model = new CustomerModel($db);
        $id = $model->create(['nom' => 'Martin', 'prenom' => 'Lea', 'num' => '0123', 'adresse' => 'Rue A']);

        self::assertTrue($model->deleteIfUnlinked($id));
        self::assertNull($model->findById($id));
    }

    public function testDeleteIfUnlinkedKeepsCustomerWithOrders(): void
    {
        $db = $this->createDatabase();
        $model = new CustomerModel($db);
        $id = $model->create(['nom' => 'Martin', 'prenom' => 'Lea', 'num' => '0123', 'adresse' => 'Rue A']);
        $db->exec("INSERT INTO orders (id_customer, date_commande, status) VALUES ($id, '2026-12-01', 'en cours')");

        self::assertFalse($model->deleteIfUnlinked($id));
        self::assertNotNull($model->findById($id));
    }

    public function testDeleteIfUnlinkedKeepsCustomerWithAnimals(): void
    {
        $db = $this->createDatabase();
        $model = new CustomerModel($db);
        $id = $model->create(['nom' => 'Martin', 'prenom' => 'Lea', 'num' => '0123', 'adresse' => 'Rue A']);
        $db->exec("INSERT INTO animal (id, id_type_animal, nom, date_naissance, poids, sexe) VALUES (1, 1, 'Milo', '2022-01-01', 4.5, 'M')");
        $db->exec("INSERT INTO animal_customer (id_animal, id_customer) VALUES (1, $id)");

        self::assertFalse($model->deleteIfUnlinked($id));
        self::assertNotNull($model->findById($id));
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT, num TEXT, adresse TEXT)');
        $db->exec('CREATE TABLE race (id INTEGER PRIMARY KEY, libelle TEXT)');
        $db->exec('CREATE TABLE type_animal (id INTEGER PRIMARY KEY, id_race INTEGER, libelle TEXT)');
        $db->exec('CREATE TABLE animal (id INTEGER PRIMARY KEY, id_type_animal INTEGER, nom TEXT, date_naissance TEXT, poids NUMERIC, sexe TEXT)');
        $db->exec('CREATE TABLE animal_customer (id INTEGER PRIMARY KEY, id_animal INTEGER, id_customer INTEGER)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, id_customer INTEGER, date_commande TEXT, status TEXT)');

        return $db;
    }
}