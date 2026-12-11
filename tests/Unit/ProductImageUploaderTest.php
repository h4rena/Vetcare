<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\ProductImageUploader;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ProductImageUploaderTest extends TestCase
{
    public function testInspectAcceptsAValidWebpProductImage(): void
    {
        $image = dirname(__DIR__, 2) . '/public/assets/images/products/dog-food.webp';

        self::assertSame(
            ['extension' => 'webp', 'mime' => 'image/webp'],
            (new ProductImageUploader())->inspect($image)
        );
    }

    public function testInspectRejectsFilesThatAreNotSupportedImages(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'product-image-');
        self::assertNotFalse($path);
        file_put_contents($path, 'not an image');

        try {
            (new ProductImageUploader())->inspect($path);
            self::fail('A non-image file should be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('Formats acceptés', $exception->getMessage());
        } finally {
            unlink($path);
        }
    }

    public function testInspectRejectsImagesLargerThanFiveMegabytes(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'product-image-');
        self::assertNotFalse($path);
        file_put_contents($path, str_repeat('x', 5242881));

        try {
            (new ProductImageUploader())->inspect($path);
            self::fail('An oversized upload should be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('5 Mo', $exception->getMessage());
        } finally {
            unlink($path);
        }
    }
}
