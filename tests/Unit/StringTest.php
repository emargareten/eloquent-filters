<?php

use Emargareten\EloquentFilters\Tests\Models\Post;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Post::create(['content' => 'Lorem ipsum dolor sit amet.']);
    Post::create(['content' => 'consectetuer adipiscing elit.']);
    Post::create(['content' => 'Quisque ante felis']);
});

test('string:exists', function () {
    Post::create(['content' => null]);

    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'exists',
        ],
    ])->count())->toBe(3);
});

test('string:not-exists', function () {
    Post::create(['content' => null]);

    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'not-exists',
        ],
    ])->count())->toBe(1);
});

test('string:in', function () {
    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'in',
            'value' => ['Lorem ipsum dolor sit amet.', 'consectetuer adipiscing elit.'],
        ],
    ])->count())->toBe(2);
});

test('string:not-in', function () {
    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'not-in',
            'value' => ['Lorem ipsum dolor sit amet.', 'consectetuer adipiscing elit.'],
        ],
    ])->count())->toBe(1);
});

test('string:equal', function () {
    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'equal',
            'value' => 'Lorem ipsum dolor sit amet.',
        ],
    ])->count())->toBe(1);
});

test('string:not-equal', function () {
    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'not-equal',
            'value' => 'Lorem ipsum dolor sit amet.',
        ],
    ])->count())->toBe(2);
});

test('string:not-equal includes null values', function () {
    Post::create(['content' => null]);

    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'not-equal',
            'value' => 'Lorem ipsum dolor sit amet.',
        ],
    ])->count())->toBe(3);
});

test('string:contains', function () {
    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'contains',
            'value' => 'Lorem',
        ],
    ])->count())->toBe(1);
});

test('string:not-contains', function () {
    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'not-contains',
            'value' => 'Lorem',
        ],
    ])->count())->toBe(2);
});

test('string:starts-with', function () {
    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'starts-with',
            'value' => 'Lorem',
        ],
    ])->count())->toBe(1);
});

test('string:not-starts-with', function () {
    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'not-starts-with',
            'value' => 'Lorem',
        ],
    ])->count())->toBe(2);
});

test('string:ends-with', function () {
    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'ends-with',
            'value' => 'amet.',
        ],
    ])->count())->toBe(1);
});

test('string:not-ends-with', function () {
    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'not-ends-with',
            'value' => 'amet.',
        ],
    ])->count())->toBe(2);
});

test('string negative operators include null values', function (string $operator, mixed $value) {
    Post::query()->delete();
    Post::create(['content' => 'Lorem']);
    Post::create(['content' => 'Ipsum']);
    Post::create(['content' => null]);

    expect(Post::filter(['property' => 'content', 'operator' => $operator, 'value' => $value])->pluck('content')->all())
        ->toBe(['Ipsum', null]);
})->with([
    ['not-contains', 'ore'],
    ['not-starts-with', 'Lor'],
    ['not-ends-with', 'rem'],
    ['not-in', ['Lorem']],
]);

test('string wildcards are matched literally', function (string $operator, string $value, array $expected) {
    Post::query()->delete();
    collect(['50% off', '50 off', 'a_b', 'axb', 'App\Models', '[x]', 'wow!'])
        ->each(fn (string $content) => Post::create(['content' => $content]));

    expect(Post::filter(['property' => 'content', 'operator' => $operator, 'value' => $value])->pluck('content')->all())
        ->toBe($expected);
})->with([
    ['contains', '%', ['50% off']],
    ['contains', 'a_b', ['a_b']],
    ['contains', 'p\M', ['App\Models']],
    ['contains', '[x', ['[x]']],
    ['contains', '!', ['wow!']],
    ['starts-with', '50%', ['50% off']],
    ['ends-with', '_b', ['a_b']],
    ['not-contains', '%', ['50 off', 'a_b', 'axb', 'App\Models', '[x]', 'wow!']],
    ['not-starts-with', 'a_', ['50% off', '50 off', 'axb', 'App\Models', '[x]', 'wow!']],
    ['not-ends-with', '_b', ['50% off', '50 off', 'axb', 'App\Models', '[x]', 'wow!']],
]);

test('string patterns are escaped for each database', function (string $driver, string $expected) {
    config()->set("database.connections.$driver", ['driver' => $driver, 'database' => 'x', 'prefix' => '']);

    $query = Post::on($driver)->filter(['property' => 'content', 'operator' => 'contains', 'value' => '5%']);

    expect($query->toSql())->toContain($expected)
        ->and($query->getBindings())->toBe(['%5!%%']);
})->with([
    ['mysql', "`posts`.`content` LIKE ? ESCAPE '!'"],
    ['pgsql', "\"posts\".\"content\"::text LIKE ? ESCAPE '!'"],
    ['sqlite', "\"posts\".\"content\" LIKE ? ESCAPE '!'"],
    ['sqlsrv', "[posts].[content] LIKE ? ESCAPE '!'"],
]);

test('character classes are only escaped for sql server', function (string $driver, string $pattern) {
    config()->set("database.connections.$driver", ['driver' => $driver, 'database' => 'x', 'prefix' => '']);

    expect(Post::on($driver)->filter(['property' => 'content', 'operator' => 'starts-with', 'value' => '[a!'])->getBindings())
        ->toBe([$pattern]);
})->with([
    ['mysql', '[a!!%'],
    ['sqlsrv', '![a!!%'],
]);

test('string searches do not depend on the backslash escapes of mysql', function () {
    DB::statement("set session sql_mode = concat(@@sql_mode, ',NO_BACKSLASH_ESCAPES')");
    Post::create(['content' => 'a_b']);
    Post::create(['content' => 'axb']);

    expect(Post::filter(['property' => 'content', 'operator' => 'contains', 'value' => 'a_b'])->pluck('content')->all())->toBe(['a_b']);
})->skip(fn () => DB::getDriverName() !== 'mysql', 'Needs MySQL.');
