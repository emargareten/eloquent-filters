<?php

namespace Emargareten\EloquentFilters\Tests;

/**
 * A class that is neither in the config nor on a model, so no filter may reach it.
 */
class UnregisteredFilter
{
    public static int $constructed = 0;

    public static int $called = 0;

    public function __construct()
    {
        self::$constructed++;
    }

    public function run(mixed $query, mixed $property, mixed $value): void
    {
        self::$called++;
    }
}
