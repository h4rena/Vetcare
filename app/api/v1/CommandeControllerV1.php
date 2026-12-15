<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\OrderModel;
use flight\Engine;

use Flight;

class CommandeControllerV1
{
    public function __construct(
        private Engine $app,
        private OrderModel $model,
    ) {}

    public static function lister(): void
    {
        $liste = OrderModel::lister();
        Flight::json($liste);
    }

    public function lire(int $id): void
    {
        $commande = $this->model->findById($id);
        if($commande === null) {
            $this->app->json(['error' => 'commande introuvable'], 404);
            return;
        }
        $this->app->json($commande,200);
    }
}
