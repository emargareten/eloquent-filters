<?php

use Carbon\CarbonPeriod;
use Emargareten\EloquentFilters\Exceptions\FilterParameterException;
use Emargareten\EloquentFilters\Tests\Models\Post;

beforeEach(function () {
    Post::create(['published_at' => now()->subDays(1)]);
    Post::create(['published_at' => now()->subDays(2)]);
    Post::create(['published_at' => now()->subDays(3)]);
    Post::create(['published_at' => now()->subDays(4)]);
});

test('date:equal', function () {
    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'equal',
            'value' => now()->subDays(1),
        ],
    ])->count())->toBe(1);
});

test('date:not-equal', function () {
    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'not-equal',
            'value' => now()->subDays(1),
        ],
    ])->count())->toBe(3);
});

test('date:not-equal includes null values', function () {
    Post::create(['published_at' => null]);

    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'not-equal',
            'value' => now()->subDays(1),
        ],
    ])->count())->toBe(4);
});

test('date:greater-than', function () {
    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'greater-than',
            'value' => now()->subDays(2),
        ],
    ])->count())->toBe(1);
});

test('date:greater-than-or-equal', function () {
    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'greater-than-or-equal',
            'value' => now()->subDays(2),
        ],
    ])->count())->toBe(2);
});

test('date:less-than', function () {
    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'less-than',
            'value' => now()->subDays(2),
        ],
    ])->count())->toBe(2);
});

test('date:less-than-or-equal', function () {
    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'less-than-or-equal',
            'value' => now()->subDays(2),
        ],
    ])->count())->toBe(3);
});

test('date:between', function () {
    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'between',
            'value' => [
                now()->subDays(4),
                now()->subDays(2),
            ],
        ],
    ])->count())->toBe(3);
});

test('date:between with one element in array acts like greater-than-or-equal', function () {
    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'between',
            'value' => [
                now()->subDays(3),
            ],
        ],
    ])->count())->toBe(3);
});

test('date:not-between', function () {
    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'not-between',
            'value' => [
                now()->subDays(4),
                now()->subDays(2),
            ],
        ],
    ])->count())->toBe(1);
});

test('date:not-between with one element in array acts like less-than', function () {
    expect(Post::filter([
        [
            'property' => 'published_at',
            'operator' => 'not-between',
            'value' => [
                now()->subDays(3),
            ],
        ],
    ])->count())->toBe(1);
});

test('date ranges cover the whole last day', function (mixed $from, mixed $to, array $inside) {
    Post::query()->delete();
    $dates = ['2020-11-30 23:59:59', '2020-12-01 00:00:00', '2020-12-31 15:00:00', '2021-01-01 00:00:00'];
    collect($dates)->each(fn (string $date) => Post::create(['created_at' => $date]));

    $matching = fn (string $operator) => Post::filter([
        'property' => 'created_at',
        'operator' => $operator,
        'value' => [$from, $to],
    ])->orderBy('created_at')->pluck('created_at')->map->toDateTimeString()->all();

    expect($matching('between'))->toBe($inside)
        ->and($matching('not-between'))->toBe(array_values(array_diff($dates, $inside)));
})->with([
    'date strings' => ['2020-12-01', '2020-12-31', ['2020-12-01 00:00:00', '2020-12-31 15:00:00']],
    'midnight objects' => [new DateTime('2020-12-01'), new DateTimeImmutable('2020-12-31'), ['2020-12-01 00:00:00']],
    'exact time strings' => ['2020-12-01 00:00:00', '2020-12-31 14:00:00', ['2020-12-01 00:00:00']],
    'exact time objects' => [new DateTime('2020-12-01 00:00:01'), new DateTime('2020-12-31 15:00:00'), ['2020-12-31 15:00:00']],
]);

test('date:not-between includes null values', function () {
    Post::create(['published_at' => null]);

    expect(Post::filter([
        'property' => 'published_at',
        'operator' => 'not-between',
        'value' => [now()->subDays(4)->toDateString(), now()->subDays(1)->toDateString()],
    ])->count())->toBe(1);
});

test('date:between with an empty bound matches nothing', function () {
    expect(Post::filter([
        'property' => 'published_at',
        'operator' => 'between',
        'value' => [null, '2100-01-01'],
    ])->count())->toBe(0);
});

test('date ranges can end on the last supported date', function () {
    $range = [now()->subDays(3)->toDateString(), '9999-12-31'];

    expect(Post::filter(['property' => 'published_at', 'operator' => 'between', 'value' => $range])->count())->toBe(3)
        ->and(Post::filter(['property' => 'published_at', 'operator' => 'not-between', 'value' => $range])->count())->toBe(1);
});

test('date ranges accept a period', function (DatePeriod $period, int $days, int $exact) {
    Post::query()->delete();
    collect(['2020-11-30', '2020-12-01', '2020-12-15', '2020-12-31 15:00:00', '2021-01-01'])
        ->each(fn (string $date) => Post::create(['created_at' => $date, 'published_at' => $date]));

    $count = fn (string $property, string $operator) => Post::filter([
        'property' => $property,
        'operator' => $operator,
        'value' => $period,
    ])->count();

    expect($count('published_at', 'between'))->toBe($days)
        ->and($count('published_at', 'not-between'))->toBe(5 - $days)
        ->and($count('created_at', 'between'))->toBe($exact)
        ->and($count('created_at', 'not-between'))->toBe(5 - $exact);
})->with([
    'carbon period' => [fn () => CarbonPeriod::create('2020-12-01', '2020-12-31'), 3, 2],
    'one day' => [fn () => CarbonPeriod::create('2020-12-31', '2020-12-31'), 1, 0],
    'php period' => [fn () => new DatePeriod(new DateTime('2020-12-01'), new DateInterval('P1D'), new DateTime('2020-12-15')), 2, 2],
]);

test('date objects in a range count as whole days when the column has no known time', function (array $casts) {
    Post::query()->delete();
    collect(['2020-11-30', '2020-12-01', '2020-12-31', '2021-01-01'])->each(fn (string $date) => Post::create(['published_at' => $date]));

    $count = fn (string $operator) => (new Post)->mergeCasts($casts)->newQuery()->filter([
        'property' => 'published_at',
        'operator' => $operator,
        'value' => [new DateTime('2020-12-01 15:00:00'), new DateTimeImmutable('2020-12-31 09:00:00')],
    ])->count();

    expect($count('between'))->toBe(2)
        ->and($count('not-between'))->toBe(2);
})->with([
    'no cast' => [[]],
    'date cast' => [['published_at' => 'date']],
    'date cast with a format' => [['published_at' => 'date:Y-m-d']],
    'immutable date cast' => [['published_at' => 'immutable_date']],
]);

test('date objects in a range are exact when the model casts the column to a datetime', function (array $casts, array $inside) {
    Post::query()->delete();
    $dates = ['2020-12-01 14:00:00', '2020-12-01 16:00:00', '2020-12-31 08:00:00', '2020-12-31 10:00:00'];
    collect($dates)->each(fn (string $date) => Post::create(['created_at' => $date]));

    // Without timestamps, only the cast tells that the column has a time
    $model = (new Post)->mergeCasts($casts);
    $model->timestamps = false;

    expect($model->newQuery()->filter([
        'property' => 'created_at',
        'operator' => 'between',
        'value' => [new DateTime('2020-12-01 15:00:00'), new DateTime('2020-12-31 09:00:00')],
    ])->orderBy('created_at')->toBase()->pluck('created_at')->all())->toBe(array_map(fn (int $key) => $dates[$key], $inside));
})->with([
    'datetime' => [['created_at' => 'datetime'], [1, 2]],
    'datetime with a format' => [['created_at' => 'datetime:Y-m-d'], [1, 2]],
    'immutable datetime' => [['created_at' => 'immutable_datetime'], [1, 2]],
    'timestamp' => [['created_at' => 'timestamp'], [1, 2]],
    'no cast' => [[], [0, 1, 2, 3]],
]);

test('date operators compare whole days', function (string $column, mixed $day) {
    Post::query()->delete();
    $dates = ['2023-12-31 23:59:59', '2024-02-28 12:00:00', '2024-02-29 00:00:00', '2024-02-29 23:59:59', '2024-03-01 00:00:00'];
    collect($dates)->each(fn (string $date, int $key) => Post::create(['views' => $key, $column => $date]));
    Post::create(['views' => 5, 'created_at' => null, 'published_at' => null]);
    Post::query()->where('views', 5)->toBase()->update(['created_at' => null]);

    $matching = fn (string $operator, mixed $value) => Post::filter([
        'property' => $column,
        'operator' => $operator,
        'value' => $value,
    ])->orderBy('views')->pluck('views')->all();

    expect($matching('equal', $day))->toBe([2, 3])
        ->and($matching('not-equal', $day))->toBe([0, 1, 4, 5])
        ->and($matching('greater-than', $day))->toBe([4])
        ->and($matching('greater-than-or-equal', $day))->toBe([2, 3, 4])
        ->and($matching('less-than', $day))->toBe([0, 1])
        ->and($matching('less-than-or-equal', $day))->toBe([0, 1, 2, 3])
        ->and($matching('between', [$day]))->toBe([2, 3, 4])
        ->and($matching('not-between', [$day]))->toBe([0, 1, 5]);
})->with(['created_at', 'published_at'])->with([
    'string' => ['2024-02-29'],
    'object' => [new DateTime('2024-02-29')],
    'object with a time' => [new DateTimeImmutable('2024-02-29 15:00:00')],
]);

test('date ranges reject a period without an end', function () {
    Post::filter([
        'property' => 'created_at',
        'operator' => 'between',
        'value' => new DatePeriod(new DateTime('2020-12-01'), new DateInterval('P1D'), 14),
    ]);
})->throws(FilterParameterException::class, 'end date');
