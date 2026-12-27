<?php

use Emargareten\EloquentFilters\Tests\Level;
use Emargareten\EloquentFilters\Tests\Models\Post;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Post::create(['views' => 1]);
    Post::create(['views' => 2]);
    Post::create(['views' => 3]);
    Post::create(['views' => 4]);
});

test('number:equal', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'equal',
            'value' => 1,
        ],
    ])->count())->toBe(1);
});

test('number:not-equal', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'not-equal',
            'value' => 1,
        ],
    ])->count())->toBe(3);
});

test('number:greater-than', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'greater-than',
            'value' => 1,
        ],
    ])->count())->toBe(3);
});

test('number:greater-than-or-equal', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'greater-than-or-equal',
            'value' => 1,
        ],
    ])->count())->toBe(4);
});

test('number:less-than', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'less-than',
            'value' => 3,
        ],
    ])->count())->toBe(2);
});

test('number:less-than-or-equal', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'less-than-or-equal',
            'value' => 3,
        ],
    ])->count())->toBe(3);
});

test('number:between', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'between',
            'value' => [1, 3],
        ],
    ])->count())->toBe(3);
});

test('number:between with one element in array acts like greater-than-or-equal', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'between',
            'value' => [2],
        ],
    ])->count())->toBe(3);
});

test('number:not-between', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'not-between',
            'value' => [1, 3],
        ],
    ])->count())->toBe(1);
});

test('number:not-between with one element in array acts like less-than', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'not-between',
            'value' => [2],
        ],
    ])->count())->toBe(1);
});

test('number:in', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'in',
            'value' => [1, 2],
        ],
    ])->count())->toBe(2);
});

test('number:not-in', function () {
    expect(Post::filter([
        [
            'property' => 'views',
            'operator' => 'not-in',
            'value' => [1, 2],
        ],
    ])->count())->toBe(2);
});

test('number negative operators include null values', function (string $operator, mixed $value) {
    Post::query()->delete();
    Post::create(['content' => '1']);
    Post::create(['content' => '5']);
    Post::create(['content' => null]);

    expect(Post::filter(['property' => 'content', 'operator' => "number:$operator", 'value' => $value])->pluck('content')->all())
        ->toBe(['1', null]);
})->with([
    ['not-equal', 5],
    ['not-in', [5]],
    ['not-between', [5, 6]],
    ['not-between', [5]],
]);

test('number:between accepts any iterable', function () {
    expect(Post::filter([
        'property' => 'views',
        'operator' => 'between',
        'value' => (function () {
            yield 1;
            yield 3;
        })(),
    ])->count())->toBe(3)
        ->and(Post::filter(['property' => 'views', 'operator' => 'between', 'value' => ['from' => 2]])->count())->toBe(3);
});

test('number ranges accept enums and expressions', function () {
    expect(Post::filter(['property' => 'views', 'operator' => 'between', 'value' => [Level::Low, Level::High]])->count())->toBe(2)
        ->and(Post::filter(['property' => 'views', 'operator' => 'between', 'value' => [DB::raw('1 + 1'), DB::raw('3')]])->count())->toBe(2)
        ->and(Post::filter(['property' => 'views', 'operator' => 'not-between', 'value' => [Level::Low, Level::High]])->count())->toBe(2);
});
