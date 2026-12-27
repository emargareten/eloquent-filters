<?php

namespace Emargareten\EloquentFilters;

use Closure;
use Emargareten\EloquentFilters\Exceptions\FilterParameterException;
use Emargareten\EloquentFilters\Support\Filter;
use Emargareten\EloquentFilters\Support\FilterApplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use ReflectionMethod;

trait Filterable
{
    /**
     * @param  array<int|string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters = []): void
    {
        if (empty($filters)) {
            return;
        }

        if (Arr::isAssoc($filters)) {
            $filters = [$filters];
        }

        foreach ($filters as $filter) {
            if (! is_array($filter) || Arr::isAssoc($filter)) {
                // Single filter - not in a group
                $this->applyFilter($query, $filter);

                continue;
            }

            // Grouped filters using OR
            $query->where(function (Builder $query) use ($filter) {
                foreach ($filter as $nestedFilter) {
                    $query->orWhere(fn (Builder $query) => $this->applyFilter($query, $nestedFilter));
                }
            });
        }
    }

    /**
     * Apply a single filter to the query.
     *
     * When a relation is given, the query is that relation's query, so the filter belongs to its model.
     */
    public function applyFilter(Builder $query, mixed $filter, ?string $relation = null): void
    {
        if ($relation) {
            $query->getModel()->applyFilter($query, $filter); // @phpstan-ignore method.notFound

            return;
        }

        // The filter types are read here, and not in the applier, because the property may be protected.
        $applier = new FilterApplier($this, $this->filterTypes ?? [], $this->getFilterClosure(...));

        $applier->apply($query, Filter::fromArray($filter));
    }

    /**
     * Get the filter method for an operator. Override this to resolve operators in another way.
     */
    protected function getFilterClosure(string $type, string $operator): Closure
    {
        $class = $this->getFilterClass($type);

        $method = Str::camel($operator);

        if (! method_exists($class, $method) || ! (new ReflectionMethod($class, $method))->isPublic()) {
            throw new FilterParameterException("Unknown filter method `$method` in $class");
        }

        return app($class)->$method(...);
    }

    /**
     * Get the filter class for a type. Override this to resolve types in another way.
     *
     * The type may come from a request, so only classes from the config or the filter types of the model are allowed.
     */
    protected function getFilterClass(string $type): string
    {
        $registered = config('eloquent-filters.filter_types', []);

        if (isset($registered[$type])) {
            return $registered[$type];
        }

        // Without the keys, because a column can have the same name as a type.
        $allowed = [...array_values($registered), ...array_values($this->filterTypes ?? [])];

        if (in_array($type, $allowed, true) && class_exists($type)) {
            return $type;
        }

        throw new FilterParameterException("Unknown filter type $type");
    }
}
