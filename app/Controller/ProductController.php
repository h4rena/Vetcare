<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ProductModel;
use App\Utils\ListQuery;
use App\Utils\ProductImageUploader;
use flight\Engine;
use flight\net\UploadedFile;
use flight\Session;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

class ProductController
{
    private const CREATE_CSRF_SESSION_KEY = 'product_create_csrf';

    public function __construct(
        private Engine $app,
        private ProductModel $model,
        private Session $session,
        private ProductImageUploader $imageUploader,
    ) {}

    public function index(): void
    {
        $query = ListQuery::fromRequest(
            $this->app->request()->query,
            ProductModel::allowedSorts(),
            'id',
            'desc',
            ListQuery::DEFAULT_PER_PAGE
        );
        $category = max(0, $query->int('category', 0));

        $result = $this->model->getProduct($query, $category);
        $result['categories'] = $this->model->categories();
        $result['csrf_token'] = $this->csrfToken();
        $user = $this->session->get('user');
        $result['can_manage'] = is_array($user)
            && in_array($user['role'] ?? null, ['gestionnaire', 'admin'], true);

        $this->app->render('products/index', $result);
    }

    public function create(): void
    {
        $this->renderCreate([
            'libelle' => '',
            'description' => '',
            'prix_unitaire' => '',
            'id_category' => '',
        ], [], 200);
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        $values = [
            'libelle' => $this->requestString($data->libelle ?? null),
            'description' => $this->requestString($data->description ?? null),
            'prix_unitaire' => $this->requestString($data->prix_unitaire ?? null),
            'id_category' => $this->requestString($data->id_category ?? null),
        ];
        $categories = $this->model->categories();
        $errors = [];
        if (!$this->hasValidCsrfToken()) {
            $errors['csrf_token'] = 'Le formulaire a expiré. Vérifiez les données puis réessayez.';
        }

        if ($values['libelle'] === '' || $this->characterLength($values['libelle']) > 255) {
            $errors['libelle'] = 'Le nom du produit est obligatoire (255 caractères maximum).';
        }
        if ($this->characterLength($values['description']) > 10000) {
            $errors['description'] = 'La description ne peut pas dépasser 10 000 caractères.';
        }
        if (
            !is_numeric($values['prix_unitaire'])
            || (float) $values['prix_unitaire'] < 0.01
            || (float) $values['prix_unitaire'] > 99999999.99
        ) {
            $errors['prix_unitaire'] = 'Saisissez un prix positif valide.';
        }
        if (
            !ctype_digit($values['id_category'])
            || (int) $values['id_category'] < 1
            || !$this->categoryExists($categories, (int) $values['id_category'])
        ) {
            $errors['id_category'] = 'Sélectionnez une catégorie valide.';
        }

        $image = $this->uploadedImage();
        if ($image instanceof UploadedFile && $image->getError() !== UPLOAD_ERR_NO_FILE) {
            if ($image->getError() !== UPLOAD_ERR_OK) {
                $errors['image'] = $image->getError() === UPLOAD_ERR_INI_SIZE
                    || $image->getError() === UPLOAD_ERR_FORM_SIZE
                    ? 'L’image dépasse la taille maximale autorisée de 5 Mo.'
                    : 'Le transfert de l’image a échoué. Sélectionnez-la à nouveau.';
            }
        } elseif ($image !== null && !($image instanceof UploadedFile)) {
            $errors['image'] = 'Sélectionnez une seule image.';
        }

        $imagePath = null;
        if ($errors === [] && $image instanceof UploadedFile && $image->getError() === UPLOAD_ERR_OK) {
            try {
                $imagePath = $this->imageUploader->store($image->getTempName());
            } catch (InvalidArgumentException $exception) {
                $errors['image'] = $exception->getMessage();
            }
        }

        if ($errors !== []) {
            $this->renderCreate($values, $errors, isset($errors['csrf_token']) ? 403 : 422, $categories);
            return;
        }

        try {
            $productId = $this->model->create([
                'libelle' => $values['libelle'],
                'description' => $values['description'],
                'prix_unitaire' => (float) $values['prix_unitaire'],
                'id_category' => (int) $values['id_category'],
                'image' => $imagePath,
            ]);
        } catch (PDOException $exception) {
            if ($imagePath !== null && !$this->imageUploader->remove($imagePath)) {
                error_log('Unable to clean up uploaded product image after database failure.');
            }
            error_log('Product creation failed: ' . $exception->getMessage());
            $this->app->response()->status(500);
            $this->app->render('errors/500');
            return;
        }

        $this->app->redirect('/produits/' . $productId, 303);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $product = $this->model->detail((int) $id);

        if ($product === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $this->app->render('products/show', [
            'product' => $product,
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    /** @param string|int $filename */
    public function image($filename): void
    {
        $name = $this->requestString($filename);
        $mime = $this->imageUploader->mimeTypeForFilename($name);
        if ($mime === null) {
            $this->renderNotFound();
            return;
        }

        $path = $this->imageUploader->pathForFilename($name);
        if (!is_file($path)) {
            $this->renderNotFound();
            return;
        }
        if (!is_readable($path)) {
            throw new RuntimeException('Unable to read a stored product image.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Unable to read a stored product image.');
        }

        $this->app->response()
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'inline; filename="product-image"')
            ->header('Cache-Control', 'public, max-age=31536000, immutable')
            ->header('X-Content-Type-Options', 'nosniff')
            ->write($contents);
    }

    /**
     * @param array{libelle: string, description: string, prix_unitaire: string, id_category: string} $values
     * @param array<string, string> $errors
     * @param array<int, array<string, mixed>>|null $categories
     */
    private function renderCreate(array $values, array $errors, int $status, ?array $categories = null): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $this->app->render('products/create', [
            'values' => $values,
            'errors' => $errors,
            'categories' => $categories ?? $this->model->categories(),
            'csrf_token' => $this->createCsrfToken(),
        ]);
    }

    /** @param array<int, array<string, mixed>> $categories */
    private function categoryExists(array $categories, int $id): bool
    {
        foreach ($categories as $category) {
            if ((int) ($category['id'] ?? 0) === $id) {
                return true;
            }
        }

        return false;
    }

    private function uploadedImage(): mixed
    {
        $files = $this->app->request()->getUploadedFiles();
        return $files['image'] ?? null;
    }

    private function renderNotFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('errors/404');
    }

    private function createCsrfToken(): string
    {
        $token = $this->session->get(self::CREATE_CSRF_SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::CREATE_CSRF_SESSION_KEY, $token);
        }

        return $token;
    }

    private function hasValidCsrfToken(): bool
    {
        $expected = $this->session->get(self::CREATE_CSRF_SESSION_KEY);
        $submitted = $this->requestString($this->app->request()->data->csrf_token ?? null);

        return is_string($expected)
            && $expected !== ''
            && $submitted !== ''
            && hash_equals($expected, $submitted);
    }

    /** @param mixed $value */
    private function requestString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function characterLength(string $value): int
    {
        $length = preg_match_all('/./us', $value);

        return $length === false ? PHP_INT_MAX : $length;
    }

    private function csrfToken(): string
    {
        $token = $this->session->get(CartController::CSRF_SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(CartController::CSRF_SESSION_KEY, $token);
        }

        return $token;
    }
}