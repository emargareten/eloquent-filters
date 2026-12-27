<?php

namespace Emargareten\EloquentFilters\Filters;

use DatePeriod;
use DateTimeImmutable;
use DateTimeInterface;
use Emargareten\EloquentFilters\Exceptions\FilterParameterException;
use Emargareten\EloquentFilters\Filters\Concerns\IncludesNulls;
use Emargareten\EloquentFilters\Filters\Concerns\ReadsRanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DateFilter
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

    public function equal(Builder $query, string $property, string|DateTimeInterface $value): void
    {
        $query->whereDate($property, '=', $value);
    }

    public function notEqual(Builder $query, string $property, string|DateTimeInterface $value): void
    {
        $this->whereOrNull($query, $property, fn (Builder $query) => $query->whereDate($property, '!=', $value));
    }

    public function greaterThan(Builder $query, string $property, string|DateTimeInterface $value): void
    {
        $query->whereDate($property, '>', $value);
    }

    public function lessThan(Builder $query, string $property, string|DateTimeInterface $value): void
    {
        $query->whereDate($property, '<', $value);
    }

    public function greaterThanOrEqual(Builder $query, string $property, string|DateTimeInterface $value): void
    {
        $query->whereDate($property, '>=', $value);
    }

    public function lessThanOrEqual(Builder $query, string $property, string|DateTimeInterface $value): void
    {
        $query->whereDate($property, '<=', $value);
    }

    /**
     * @param  iterable<int, mixed>  $values
     */
    public function between(Builder $query, string $property, iterable $values): void
    {
        $values = $this->dateRange($query, $property, $values);

        if (count($values) === 1) {
            $query->whereDate($property, '>=', $values[0]);
        } elseif ($values[0] !== null && $nextDay = $this->nextDay($values[1])) {
            $query->where($property, '>=', $values[0])->where($property, '<', $nextDay);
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
     * Read the bounds of a range, using only the day of date objects unless the column is known to have a time.
     *
     * A date column has no time, so an object with a time would exclude its own day as the start of a range.
     *
     * @param  iterable<int, mixed>  $values
     * @return non-empty-list<mixed>
     */
    private function dateRange(Builder $query, string $property, iterable $values): array
    {
        if ($values instanceof DatePeriod) {
            $end = $values->getEndDate() ?? throw new FilterParameterException('A period must have an end date');
            $values = [$values->getStartDate(), $end];
        }

        $values = $this->rangeValues($values);

        if ($this->hasTime($query->getModel(), Str::afterLast($property, '.'))) {
            return $values;
        }

        return array_map(fn (mixed $value) => $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value, $values);
    }

    /**
     * Determine if the model says that a column is a date with a time.
     */
    private function hasTime(Model $model, string $column): bool
    {
        return in_array($column, $model->getDates(), true)
            || Str::startsWith($model->getCasts()[$column] ?? '', ['datetime', 'immutable_datetime', 'timestamp']);
    }

    /**
     * Get the day after a `Y-m-d` date, or null for other values and for the last date that databases support.
     */
    private function nextDay(mixed $day): ?string
    {
        $date = is_string($day) ? DateTimeImmutable::createFromFormat('!Y-m-d', $day) : false;

        if (! $date || $date->format('Y-m-d') !== $day || $day === '9999-12-31') {
            return null;
        }

        return $date->modify('+1 day')->format('Y-m-d');
    }
}
