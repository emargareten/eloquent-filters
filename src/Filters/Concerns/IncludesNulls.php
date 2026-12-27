<?php

namespace Emargareten\EloquentFilters\Filters\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;

trait IncludesNulls
{
    /**
     * Apply a negative filter that also matches null, which SQL leaves out of every comparison.
     *
     * @param  Closure(Builder): mixed  $filter
     */
    private function whereOrNull(Builder $query, string $property, Closure $filter): void
    {
        $query->where(function (Builder $query) use ($property, $filter) {
            $filter($query);

            $query->orWhereNull($property);
        });
    }
}
