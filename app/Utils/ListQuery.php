<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Normalizes list query params (search, sort, direction, pagination).
 * Use a whitelist for sortable columns in the caller.
 */
final class ListQuery
{
    /** Default number of rows displayed on paginated lists. */
    public const DEFAULT_PER_PAGE = 20;

    public string $q;
    public string $sort;
    public string $dir;
    public int $page;
    public int $perPage;

    /** @var array<string, mixed> */
    private array $raw;

    /**
     * @param array<string, mixed> $raw
     * @param string[] $allowedSorts
     */
    public function __construct(
        array $raw,
        array $allowedSorts,
        string $defaultSort = 'id',
        string $defaultDir = 'desc',
        int $perPage = self::DEFAULT_PER_PAGE
    ) {
        $this->raw = $raw;
        $this->q = trim((string) ($raw['q'] ?? ''));
        $sort = (string) ($raw['sort'] ?? $defaultSort);
        $this->sort = in_array($sort, $allowedSorts, true) ? $sort : $defaultSort;
        $dir = strtolower((string) ($raw['dir'] ?? $defaultDir));
        $this->dir = $dir === 'asc' ? 'asc' : 'desc';
        $this->page = max(1, (int) ($raw['page'] ?? 1));
        $this->perPage = max(1, min(50, $perPage));
    }

    /**
     * @param mixed $query Collection/array-like query params
     * @param string[] $allowedSorts
     */
    public static function fromRequest($query, array $allowedSorts, string $defaultSort = 'id', string $defaultDir = 'desc', int $perPage = self::DEFAULT_PER_PAGE): self
    {
        $raw = [];
        if (is_array($query)) {
            $raw = $query;
        } elseif (is_object($query) && method_exists($query, 'getData')) {
            $data = $query->getData();
            if (is_array($data)) {
                $raw = $data;
            }
        } elseif (is_object($query) && $query instanceof \Traversable) {
            foreach ($query as $key => $value) {
                if (is_string($key)) {
                    $raw[$key] = $value;
                }
            }
        }

        return new self($raw, $allowedSorts, $defaultSort, $defaultDir, $perPage);
    }

    public function int(string $name, int $default = 0): int
    {
        if (!array_key_exists($name, $this->raw) || $this->raw[$name] === '' || $this->raw[$name] === null) {
            return $default;
        }
        return (int) $this->raw[$name];
    }

    public function string(string $name, string $default = ''): string
    {
        if (!array_key_exists($name, $this->raw) || $this->raw[$name] === null) {
            return $default;
        }
        return trim((string) $this->raw[$name]);
    }

    /**
     * @param string[] $allowed
     */
    public function enum(string $name, array $allowed, string $default = ''): string
    {
        $value = $this->string($name, $default);
        return in_array($value, $allowed, true) ? $value : $default;
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function sqlDir(): string
    {
        return $this->dir === 'asc' ? 'ASC' : 'DESC';
    }
}
