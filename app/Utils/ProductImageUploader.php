<?php

declare(strict_types=1);

namespace App\Utils;

use InvalidArgumentException;
use RuntimeException;

final class ProductImageUploader
{
    private const MAX_BYTES = 5242880;

    /** @var array<string, array{extension: string, mime: string}> */
    private const IMAGE_TYPES = [
        'image/jpeg' => ['extension' => 'jpg', 'mime' => 'image/jpeg'],
        'image/png' => ['extension' => 'png', 'mime' => 'image/png'],
        'image/webp' => ['extension' => 'webp', 'mime' => 'image/webp'],
    ];

    private string $storageDirectory;

    public function __construct()
    {
        $this->storageDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR
            . 'storage' . DIRECTORY_SEPARATOR . 'product-images';
    }

    /**
     * @throws InvalidArgumentException When the uploaded file is not a supported image.
     * @throws RuntimeException When the image cannot be stored safely.
     */
    public function store(string $temporaryPath): string
    {
        if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
            throw new InvalidArgumentException('Sélectionnez une image téléversée valide.');
        }

        $image = $this->inspect($temporaryPath);
        if (
            is_link($this->storageDirectory)
            || (!is_dir($this->storageDirectory)
                && !mkdir($this->storageDirectory, 0750, true)
                && !is_dir($this->storageDirectory))
        ) {
            throw new RuntimeException('Impossible de préparer le stockage des images produit.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $image['extension'];
        $target = $this->storageDirectory . DIRECTORY_SEPARATOR . $filename;
        if (file_exists($target) || !move_uploaded_file($temporaryPath, $target)) {
            throw new RuntimeException('Impossible d’enregistrer l’image du produit.');
        }
        if (!chmod($target, 0640)) {
            $removed = unlink($target);
            throw new RuntimeException(
                'Impossible de sécuriser l’image téléversée.'
                    . ($removed ? '' : ' Le fichier temporaire n’a pas pu être nettoyé.')
            );
        }

        return 'images/products/' . $filename;
    }

    /**
     * @return array{extension: string, mime: string}
     */
    public function inspect(string $temporaryPath): array
    {
        if ($temporaryPath === '' || !is_file($temporaryPath) || !is_readable($temporaryPath)) {
            throw new InvalidArgumentException('Le fichier image est introuvable ou illisible.');
        }

        $size = filesize($temporaryPath);
        if ($size === false) {
            throw new RuntimeException('Impossible de lire la taille de l’image téléversée.');
        }
        if ($size < 1 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('L’image doit peser au maximum 5 Mo.');
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $fileInfo->file($temporaryPath);
        $image = getimagesize($temporaryPath);
        if (
            !is_string($mime)
            || !isset(self::IMAGE_TYPES[$mime])
            || $image === false
            || $image['mime'] !== $mime
        ) {
            throw new InvalidArgumentException('Formats acceptés : JPEG, PNG ou WebP.');
        }

        $width = $image[0];
        $height = $image[1];
        if ($width < 1 || $height < 1 || $width > 6000 || $height > 6000 || $width * $height > 20000000) {
            throw new InvalidArgumentException('Les dimensions de l’image sont trop grandes.');
        }

        return self::IMAGE_TYPES[$mime];
    }

    public function pathForFilename(string $filename): string
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
            throw new InvalidArgumentException('Nom d’image produit invalide.');
        }

        return $this->storageDirectory . DIRECTORY_SEPARATOR . $filename;
    }

    public function mimeTypeForFilename(string $filename): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
            return null;
        }

        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        foreach (self::IMAGE_TYPES as $type) {
            if ($type['extension'] === $extension) {
                return $type['mime'];
            }
        }

        return null;
    }

    public function remove(string $storedPath): bool
    {
        if (!preg_match('#^images/products/([a-f0-9]{32}\.(jpg|png|webp))$#', $storedPath, $matches)) {
            return false;
        }

        $path = $this->pathForFilename($matches[1]);
        if (!file_exists($path)) {
            return true;
        }

        return is_file($path) && !is_link($path) && unlink($path);
    }
}