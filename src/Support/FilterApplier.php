<?php

namespace Emargareten\EloquentFilters\Support;

use Closure;
use Emargareten\EloquentFilters\Exceptions\FilterParameterException;
use Emargareten\EloquentFilters\Filterable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use ReflectionMethod;
use TypeError;

/**
 * Applies parsed filters to the query of a filterable model.
 *
 * Filters usually come straight from a request, so nothing in them may name a method or a class that the model or
 * the config did not expose as a filter.
 *
 * @internal
 */
final class FilterApplier
{
    /**
     * @param  array<string, string>  $filterTypes
     * @param  Closure(string, string): Closure  $resolveFilter  Gets the filter for a type and an operator
     */
    public function __construct(
        private readonly Model $model,
        private readonly array $filterTypes,
        private readonly Closure $resolveFilter,
    ) {}

    public function apply(Builder $query, Filter $filter): void
    {
        if ($customFilter = $this->customFilter($filter->property)) {
            $this->constrain($query, $filter->negate, $customFilter, $filter->operator, $filter->value);
        } elseif (str_contains($filter->property, '.')) {
            $this->applyToRelatedProperty($query, $filter);
        } elseif (is_array($filter->operator)) {
            $this->applyToRelation($query, $filter, $filter->operator);
        } else {
            $this->applyToColumn($query, $filter);
        }
    }

    /**
     * Get the custom filter for a property.
     *
     * Custom filters are the `filter*` methods of the application, and not those that Laravel's own classes have.
     */
    private function customFilter(string $property): ?Closure
    {
        $method = 'filter'.Str::studly($property);

        if (! method_exists($this->model, $method)) {
            return null;
        }

        $reflection = new ReflectionMethod($this->model, $method);

        // Method names ignore case, so `filterS` also finds a method called `filters`.
        if (! preg_match('/^filter[^a-z]/', $reflection->getName())) {
            return null;
        }

        $class = $reflection->getDeclaringClass();

        // The name of an anonymous class starts with the name of its parent.
        return $class->isAnonymous() || ! str_starts_with($class->getName(), 'Illuminate\\')
            ? $reflection->getClosure($this->model)
            : null;
    }

    /**
     * Filter by a property of a relation using dot notation.
     */
    private function applyToRelatedProperty(Builder $query, Filter $filter): void
    {
        [$relation, $property] = explode('.', $filter->property, 2);

        // Negating excludes models that have a match, so it applies to the last relation in the path.
        $isLast = ! str_contains($property, '.') && ! is_array($filter->operator);

        $this->whereRelation($query, $relation, $filter->negate && $isLast, [
            'property' => $property,
            'operator' => $filter->operator,
            'value' => $filter->value,
            'negate' => $filter->negate && ! $isLast,
        ]);
    }

    /**
     * Filter by a relation using multiple filters that must all match the same related model.
     *
     * @param  array<int|string, mixed>  $filters
     */
    private function applyToRelation(Builder $query, Filter $filter, array $filters): void
    {
        $relation = $filter->negate ? Str::after($filter->property, '!') : $filter->property;

        $this->whereRelation($query, $relation, $filter->negate, $filters);
    }

    private function applyToColumn(Builder $query, Filter $filter): void
    {
        $property = $filter->property;
        $operator = $filter->operator;

        if (! array_key_exists($property, $this->filterTypes)) {
            throw new FilterParameterException("Property $property is not defined in the filterTypes array in model ".$this->model::class);
        }

        if (! is_string($operator)) {
            throw new FilterParameterException("Operator for property $property must be a string");
        }

        $type = str_contains($operator, ':') ? Str::before($operator, ':') : $this->filterTypes[$property];
        $closure = ($this->resolveFilter)($type, Str::after($operator, ':'));

        $this->constrain($query, $filter->negate, $closure, $this->model->qualifyColumn($property), $filter->value);
    }

    /**
     * @param  array<int|string, mixed>  $filters
     */
    private function whereRelation(Builder $query, string $relation, bool $negate, array $filters): void
    {
        if (! Relations::has($this->model, $relation)) {
            throw new FilterParameterException(
                "`$relation` is not a relation in model ".$this->model::class.' (relation methods must declare their return type)'
            );
        }

        $constraint = function (Builder $query) use ($relation, $filters): void {
            $related = $query->getModel();

            if (! in_array(Filterable::class, class_uses_recursive($related), true)) {
                throw new FilterParameterException("Model of relation `$relation` must use the Filterable trait: ".$related::class);
            }

            $query->filter($filters); // @phpstan-ignore method.notFound
        };

        $negate
            ? $query->whereDoesntHave($relation, $constraint)
            : $query->whereHas($relation, $constraint);
    }

    /**
     * Run a filter on the query, keeping only the rows it does not match when negated.
     */
    private function constrain(Builder $query, bool $negate, Closure $filter, mixed ...$arguments): void
    {
        if (! $negate) {
            $this->call($filter, $query, ...$arguments);

            return;
        }

        $query->where(function (Builder $query) use ($filter, $arguments) {
            $this->call($filter, $query, ...$arguments);

            $base = $query->getQuery();

            if (
                $base->joins || $base->groups || $base->havings || $base->unions
                || $base->limit !== null || $base->offset !== null
            ) {
                throw new FilterParameterException('Only filters that just add where clauses can be negated');
            }

            if (! $base->wheres) {
                return;
            }

            $condition = Str::after($base->getGrammar()->compileWheres($base), 'where ');
            $bindings = $base->getRawBindings()['where'];

            $base->wheres = [];
            $base->setBindings([], 'where');

            // A plain NOT drops the rows where the condition is null, such as `name = ?` on a null name.
            $base->whereRaw("case when $condition then 0 else 1 end = 1", $bindings); // @phpstan-ignore argument.type
        });
    }

    /**
     * Call a filter, reporting arguments of the wrong type as invalid filter parameters.
     */
    private function call(Closure $filter, mixed ...$arguments): void
    {
        try {
            $filter(...$arguments);
        } catch (TypeError $e) {
            // Only the errors about this call are invalid parameters, those from inside the filter are bugs in it.
            if (! str_contains($e->getMessage(), 'called in '.__FILE__)) {
                throw $e;
            }

            // PHP's own message also has the class of the filter and the path of this file.
            preg_match('/(\$\w+)\) (must be .+), called in /', $e->getMessage(), $matches);

            throw new FilterParameterException(
                $matches ? "Invalid filter parameter `$matches[1]`: $matches[2]" : 'Invalid filter parameter',
                previous: $e
            );
        }
    }
}
