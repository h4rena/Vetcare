<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Example ActiveRecord model for the posts table.
 *
 * @property int         $id
 * @property string      $title
 * @property string|null $content
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @link https://docs.flightphp.com/awesome-plugins/active-record
 */
class Post extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'posts');
    }

    /**
     * Latest posts first.
     *
     * @return array<int, \flight\ActiveRecord>
     */
    public function latest(): array
    {
        return $this->orderByColumn('id', 'DESC')->findAll();
    }

    /**
     * Find one post by primary key.
     */
    public function findById(int $id): ?self
    {
        $found = $this->find($id);

        return $found instanceof self && $found->isHydrated() ? $found : null;
    }
}
