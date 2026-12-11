<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\ProductModel;
use App\Utils\ListQuery;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class ProductModelTest extends TestCase
{
    public function testPaginateReturnsTheRequestedPageSlice(): void
    {
        $db = $this->createDatabase();
        foreach (range(1, 5) as $id) {
            $db->exec(
                "INSERT INTO product (id, id_category, libelle, description, prix_unitaire)"
                . " VALUES ({$id}, 1, 'Produit {$id}', 'Desc {$id}', 10)"
            );
        }

        $query = new ListQuery(
            ['page' => 2, 'sort' => 'id', 'dir' => 'asc'],
            ProductModel::allowedSorts(),
            'id',
            'asc',
            2
        );

        $result = (new ProductModel($db))->getProduct($query, 0);

        self::assertSame(5, $result['total']);
        self::assertSame(3, $result['pages']);
        self::assertSame(2, $result['page']);
        self::assertSame([3, 4], array_column($result['items'], 'id'));
    }

    public function testPaginateFiltersByCategoryAndSearch(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO category (id, libelle) VALUES (1, 'Aliment'), (2, 'Jouet')");
        $db->exec(
            "INSERT INTO product (id, id_category, libelle, description, prix_unitaire)"
            . " VALUES (1, 1, 'Croquettes', 'Boeuf', 10), (2, 1, 'Croquettes chat', 'Volaille', 12), (3, 2, 'Souris', '', 5)"
        );

        $query = new ListQuery(
            ['q' => 'croquettes', 'sort' => 'id', 'dir' => 'asc'],
            ProductModel::allowedSorts(),
            'id',
            'asc',
            20
        );

        $result = (new ProductModel($db))->getProduct($query, 1);

        self::assertSame(2, $result['total']);
        self::assertSame([1, 2], array_column($result['items'], 'id'));
        self::assertSame(1, $result['category']);
    }

    public function testDetailReturnsProductAndCategoryOrNullWhenMissing(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO category (id, libelle) VALUES (1, 'Aliment')");
        $db->exec(
            "INSERT INTO product (id, id_category, libelle, description, prix_unitaire)"
            . " VALUES (1, 1, 'Croquettes', 'Boeuf', 10)"
        );

        $model = new ProductModel($db);
        $product = $model->detail(1);

        self::assertNotNull($product);
        self::assertSame(1, $product['id']);
        self::assertSame('Croquettes', $product['libelle']);
        self::assertSame('Aliment', $product['categorie']);
        self::assertNull($model->detail(999));
    }

    public function testCartItemsUseTheRequestedQuantitiesAndDatabasePrices(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO category (id, libelle) VALUES (1, 'Aliment')");
        $db->exec(
            "INSERT INTO product (id, id_category, libelle, description, prix_unitaire)"
            . " VALUES (1, 1, 'Croquettes', '', 12000)"
        );

        $items = (new ProductModel($db))->cartItems([1 => 3]);

        self::assertSame(1, $items[0]['id']);
        self::assertSame(3, $items[0]['quantity']);
        self::assertSame(12000.0, $items[0]['prix_unitaire']);
        self::assertSame(36000.0, $items[0]['subtotal']);
        self::assertSame([], (new ProductModel($db))->cartItems([]));
    }

    public function testCreateStoresProductDetailsAndImagePath(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO category (id, libelle) VALUES (2, 'Accessoires')");

        $id = (new ProductModel($db))->create([
            'libelle' => 'Gamelle',
            'description' => 'Gamelle inox',
            'prix_unitaire' => 12000.0,
            'id_category' => 2,
            'image' => 'images/products/0123456789abcdef0123456789abcdef.jpg',
        ]);

        self::assertSame(1, $id);
        $product = (new ProductModel($db))->detail($id);
        self::assertNotNull($product);
        self::assertSame('images/products/0123456789abcdef0123456789abcdef.jpg', $product['image']);
        self::assertSame('Accessoires', $product['categorie']);
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE category (id INTEGER PRIMARY KEY, libelle TEXT)');
        $db->exec(
            'CREATE TABLE product (id INTEGER PRIMARY KEY, id_category INTEGER, libelle TEXT, description TEXT, prix_unitaire NUMERIC, image TEXT)'
        );

        return $db;
    }
}
