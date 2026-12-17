<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Resolves the requested API version from an Accept header.
 *
 * Vendor media types win: application/vnd.vetcare.v1+json -> v1,
 * application/vnd.vetcare.v2+json -> v2. Plain application/json and the
 * wildcard media type fall back to the current stable version. An unknown vendor version is
 * reported as unsupported (null) so the caller can answer 406.
 */
final class ApiVersionNegotiator
{
    public const DEFAULT_VERSION = 'v2';

    /** @var string[] */
    public const SUPPORTED_VERSIONS = ['v1', 'v2'];

    public function resolve(string $accept): ?string
    {
        $accept = trim($accept);
        if ($accept === '') {
            return self::DEFAULT_VERSION;
        }

        $hasJsonFallback = false;
        foreach (explode(',', $accept) as $candidate) {
            $parts = explode(';', $candidate);
            $mediaType = strtolower(trim($parts[0]));

            if ($mediaType === 'application/json' || $mediaType === '*/*') {
                $hasJsonFallback = true;
                continue;
            }

            if (preg_match('~^application/vnd\.[a-z0-9._-]*v([1-9][0-9]*)\+json$~', $mediaType, $matches) === 1) {
                $version = 'v' . $matches[1];

                return in_array($version, self::SUPPORTED_VERSIONS, true) ? $version : null;
            }
        }

        return $hasJsonFallback ? self::DEFAULT_VERSION : null;
    }
}
