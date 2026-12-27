<?php

namespace Emargareten\EloquentFilters\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use ReflectionMethod;

/**
 * Tells whether a name is a relation of a model without calling it, since calling a method to find out may already do
 * harm (`truncate`, `delete`).
 *
 * @internal
 */
final class Relations
{
    public static function has(Model $model, string $name): bool
    {
        if (! method_exists($model, $name)) {
            // Registered with `resolveRelationUsing`
            return $model->isRelation($name);
        }

        $method = new ReflectionMethod($model, $name);

        if (
            ! $method->isPublic()
            || $method->isStatic()
            || $method->getNumberOfRequiredParameters() > 0
            || $method->getDeclaringClass()->getName() === Model::class
        ) {
            return false;
        }

        foreach (explode('|', ltrim((string) $method->getReturnType(), '?')) as $type) {
            if (is_a($type, Relation::class, true)) {
                return true;
            }
        }

        return false;
    }
}
