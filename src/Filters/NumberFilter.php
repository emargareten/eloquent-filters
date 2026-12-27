<?php

namespace Emargareten\EloquentFilters\Filters;

use Emargareten\EloquentFilters\Filters\Concerns\IncludesNulls;
use Emargareten\EloquentFilters\Filters\Concerns\ReadsRanges;
use Illuminate\Database\Eloquent\Builder;

class NumberFilter
{
    use IncludesNulls, ReadsRanges;

    public function exists(Builder $query, string $property): void
    {
        $query->whereNotNull($property);
    }

    public function notExists(Builder $query, string $property): void
    {
        $query->whereNull($property);
    }

    public function equal(Builder $query, string $property, string|int|float $value): void
    {
        $query->where($property, $value);
    }

    public function notEqual(Builder $query, string $property, string|int|float $value): void
    {
        $this->whereOrNull($query, $property, fn (Builder $query) => $query->where($property, '!=', $value));
    }

    public function greaterThan(Builder $query, string $property, string|int|float $value): void
    {
        $query->where($property, '>', $value);
    }

    public function lessThan(Builder $query, string $property, string|int|float $value): void
    {
        $query->where($property, '<', $value);
    }

    public function greaterThanOrEqual(Builder $query, string $property, string|int|float $value): void
    {
        $query->where($property, '>=', $value);
    }

    public function lessThanOrEqual(Builder $query, string $property, string|int|float $value): void
    {
        $query->where($property, '<=', $value);
    }

    /**
     * @param  iterable<int, mixed>  $values
     */
    public function between(Builder $query, string $property, iterable $values): void
    {
        $values = $this->rangeValues($values);

        if (count($values) === 1) {
            $query->where($property, '>=', $values[0]);
        } else {
            $query->whereBetween($property, $values);
        }
    }

    /**
     * @param  iterable<int, mixed>  $values
     */
    public function notBetween(Builder $query, string $property, iterable $values): void
    {
        // `self`, so that overriding `between` in a subclass leaves this operator as it is.
        $this->whereOrNull($query, $property, fn (Builder $query) => $query
            ->whereNot(fn (Builder $query) => self::between($query, $property, $values))
        );
    }

    /**
     * @param  array<int, mixed>  $values
     */
    public function in(Builder $query, string $property, array $values): void
    {
        $query->whereIn($property, $values);
    }

    /**
     * @param  array<int, mixed>  $values
     */
    public function notIn(Builder $query, string $property, array $values): void
    {
        $this->whereOrNull($query, $property, fn (Builder $query) => $query->whereNotIn($property, $values));
    }
}
