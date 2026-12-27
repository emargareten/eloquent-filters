<?php

namespace Emargareten\EloquentFilters\Filters\Concerns;

use Emargareten\EloquentFilters\Exceptions\FilterParameterException;

trait ReadsRanges
{
    /**
     * @param  iterable<int, mixed>  $values
     * @return non-empty-list<mixed>
     */
    private function rangeValues(iterable $values): array
    {
        $values = iterator_to_array($values, false);

        if ($values === []) {
            throw new FilterParameterException('A range needs at least one value');
        }

        foreach ($values as $value) {
            if (is_array($value)) {
                throw new FilterParameterException('Range values must not be arrays');
            }
        }

        return $values;
    }
}
