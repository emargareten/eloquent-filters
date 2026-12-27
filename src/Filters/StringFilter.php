<?php

namespace Emargareten\EloquentFilters\Filters;

use Emargareten\EloquentFilters\Filters\Concerns\IncludesNulls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Illuminate\Database\Query\Grammars\SqlServerGrammar;

class StringFilter
{
    use IncludesNulls;

    public function exists(Builder $query, string $property): void
    {
        $query->whereNotNull($property);
    }

    public function notExists(Builder $query, string $property): void
    {
        $query->whereNull($property);
    }

    public function equal(Builder $query, string $property, string $value): void
    {
        $query->where($property, $value);
    }

    public function notEqual(Builder $query, string $property, string $value): void
    {
        $this->whereOrNull($query, $property, fn (Builder $query) => $query->where($property, '!=', $value));
    }

    public function contains(Builder $query, string $property, string $value): void
    {
        $this->whereLike($query, $property, '%', $value, '%');
    }

    public function notContains(Builder $query, string $property, string $value): void
    {
        $this->whereNotLike($query, $property, '%', $value, '%');
    }

    public function startsWith(Builder $query, string $property, string $value): void
    {
        $this->whereLike($query, $property, '', $value, '%');
    }

    public function notStartsWith(Builder $query, string $property, string $value): void
    {
        $this->whereNotLike($query, $property, '', $value, '%');
    }

    public function endsWith(Builder $query, string $property, string $value): void
    {
        $this->whereLike($query, $property, '%', $value, '');
    }

    public function notEndsWith(Builder $query, string $property, string $value): void
    {
        $this->whereNotLike($query, $property, '%', $value, '');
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

    /**
     * Match a value literally, with an optional wildcard before and after it.
     *
     * The escape character is always set, because the default differs between databases and MySQL's SQL modes.
     */
    private function whereLike(Builder $query, string $property, string $before, string $value, string $after): void
    {
        $grammar = $query->getQuery()->getGrammar();

        $column = $grammar->wrap($property).($grammar instanceof PostgresGrammar ? '::text' : '');

        $value = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);

        if ($grammar instanceof SqlServerGrammar) {
            // Brackets are character classes in SQL Server, and other databases may not accept them escaped.
            $value = str_replace('[', '![', $value);
        }

        $query->whereRaw("$column LIKE ? ESCAPE '!'", [$before.$value.$after]); // @phpstan-ignore argument.type
    }

    private function whereNotLike(Builder $query, string $property, string $before, string $value, string $after): void
    {
        $this->whereOrNull($query, $property, fn (Builder $query) => $query
            ->whereNot(fn (Builder $query) => $this->whereLike($query, $property, $before, $value, $after))
        );
    }
}
