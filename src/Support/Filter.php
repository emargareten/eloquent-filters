<?php

namespace Emargareten\EloquentFilters\Support;

use Emargareten\EloquentFilters\Exceptions\FilterParameterException;

/**
 * A single parsed filter.
 *
 * @internal
 */
final class Filter
{
    private function __construct(
        public readonly string $property,
        public readonly mixed $operator,
        public readonly mixed $value,
        public readonly bool $negate,
    ) {}

    public static function fromArray(mixed $filter): self
    {
        if (! is_array($filter)) {
            throw new FilterParameterException('Each filter must be an array');
        }

        if (! isset($filter['property'])) {
            throw new FilterParameterException('Filter property is not set');
        }

        if (! is_string($filter['property'])) {
            throw new FilterParameterException('Filter property must be a string');
        }

        return new self(
            $filter['property'],
            $filter['operator'] ?? 'equal',
            $filter['value'] ?? null,
            filter_var($filter['negate'] ?? false, FILTER_VALIDATE_BOOLEAN),
        );
    }
}
