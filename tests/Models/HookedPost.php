<?php

namespace Emargareten\EloquentFilters\Tests\Models;

use Closure;
use Emargareten\EloquentFilters\Filterable;
use Emargareten\EloquentFilters\Filters\NumberFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A model that customizes how filters are resolved.
 */
class HookedPost extends Model
{
    use Filterable {
        getFilterClass as baseFilterClass;
        getFilterClosure as baseFilterClosure;
    }

    protected $table = 'posts';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    public function getFilterTypesAttribute(): array
    {
        return ['views' => 'money', 'content' => 'string'];
    }

    protected function getFilterClass(string $type): string
    {
        return $type === 'money' ? NumberFilter::class : $this->baseFilterClass($type);
    }

    protected function getFilterClosure(string $type, string $operator): Closure
    {
        return $operator === 'shouts'
            ? fn (Builder $query, string $property, string $value) => $query->where($property, strtoupper($value))
            : $this->baseFilterClosure($type, $operator);
    }
}
