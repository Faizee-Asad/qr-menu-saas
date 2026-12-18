<?php
declare(strict_types=1);

/**
 * Base Model
 * Provides shared table helpers while enforcing prepared statements.
 */
abstract class Model
{
    protected string $table = '';

    protected function db(): PDO
    {
        return Database::connection();
    }
}
