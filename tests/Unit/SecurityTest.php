<?php

use Emargareten\EloquentFilters\Exceptions\FilterParameterException;
use Emargareten\EloquentFilters\Filters\NumberFilter;
use Emargareten\EloquentFilters\Tests\Models\Comment;
use Emargareten\EloquentFilters\Tests\Models\Post;
use Emargareten\EloquentFilters\Tests\UnregisteredFilter;
use Illuminate\Database\Eloquent\Model;

test('only relations can be reached through the property', function (string $method) {
    Post::create(['content' => 'Lorem']);

    expect(fn () => Post::filter(['property' => "$method.content", 'value' => 'x'])->count())
        ->toThrow(FilterParameterException::class)
        ->and(fn () => Post::filter(['property' => $method, 'operator' => ['property' => 'content']])->count())
        ->toThrow(FilterParameterException::class)
        ->and(fn () => Post::filter(['property' => $method, 'operator' => ['property' => 'content'], 'negate' => true])->count())
        ->toThrow(FilterParameterException::class)
        ->and(Post::count())->toBe(1);
})->with([
    'query builder method' => 'truncate',
    'model method' => 'delete',
    'relation factory on the base model' => 'morphTo',
    'custom method with another return type' => 'purge',
    'relation with only a docblock' => 'untypedComments',
    'missing method' => 'nope',
    'empty name' => '',
]);

test('nested relations are checked on the related model', function () {
    Post::create(['content' => 'Lorem'])->comments()->create(['body' => 'x']);

    expect(fn () => Post::filter(['property' => 'comments.truncate.x'])->count())
        ->toThrow(FilterParameterException::class)
        ->and(Comment::count())->toBe(1);
});

test('relations registered with resolveRelationUsing can be filtered', function () {
    Post::resolveRelationUsing('dynamicComments', fn (Model $post) => $post->hasMany(Comment::class, 'post_id'));

    Post::create()->comments()->create(['body' => 'Lorem']);
    Post::create()->comments()->create(['body' => 'Ipsum']);

    expect(Post::filter(['property' => 'dynamicComments.body', 'value' => 'Lorem'])->count())->toBe(1);
});

test('related models must use the filterable trait', function () {
    Post::create()->comments()->create(['body' => 'Lorem']);

    Post::filter(['property' => 'plainComments.body', 'value' => 'Lorem'])->count();
})->throws(FilterParameterException::class, 'Filterable');

test('an operator cannot name an unregistered class', function () {
    UnregisteredFilter::$constructed = UnregisteredFilter::$called = 0;

    expect(fn () => Post::filter([
        'property' => 'content',
        'operator' => UnregisteredFilter::class.':run',
        'value' => 'x',
    ])->count())->toThrow(FilterParameterException::class)
        ->and(UnregisteredFilter::$constructed)->toBe(0)
        ->and(UnregisteredFilter::$called)->toBe(0);
});

test('an operator can name a class registered in the config or on the model', function () {
    Post::create(['content' => '5', 'created_at' => '2020-01-01']);

    expect(Post::filter(['property' => 'content', 'operator' => NumberFilter::class.':equal', 'value' => 5])->count())->toBe(1);

    config()->set('eloquent-filters.filter_types', ['string' => UnregisteredFilter::class]);

    expect(Post::filter([
        'property' => 'created_at',
        'operator' => (new Post)->filterTypes['created_at'].':equal',
        'value' => '2020-01-01',
    ])->count())->toBe(1);
});

test('an operator can name a registered class when a column is named like its type', function () {
    $model = new class extends Post
    {
        public array $filterTypes = ['number' => 'string', 'views' => 'string'];

        protected $table = 'posts';
    };

    Post::create(['views' => 5]);

    expect($model->newQuery()->filter(['property' => 'views', 'operator' => NumberFilter::class.':equal', 'value' => 5])->count())->toBe(1);
});

test('non public filter methods are not operators', function () {
    Post::filter(['property' => 'views', 'operator' => 'range-values', 'value' => [1, 2]])->count();
})->throws(FilterParameterException::class);

test('methods of the framework are not custom filters', function () {
    // Laravel's models have a `filterModelEventResults` method
    Post::filter(['property' => 'model-event-results'])->count();
})->throws(FilterParameterException::class, 'not defined in the filterTypes');

test('an unregistered class in an operator is not autoloaded', function () {
    $requested = [];

    $autoloader = function (string $class) use (&$requested) {
        $requested[] = $class;
    };

    spl_autoload_register($autoloader, prepend: true);

    try {
        expect(fn () => Post::filter(['property' => 'content', 'operator' => 'Unknown\Thing:run', 'value' => 'x'])->count())
            ->toThrow(FilterParameterException::class);
    } finally {
        spl_autoload_unregister($autoloader);
    }

    expect($requested)->not->toContain('Unknown\Thing');
});

test('model methods that only start with filter are not custom filters', function (string $property) {
    Post::$filtersCalled = 0;

    expect(fn () => Post::filter(['property' => $property])->count())->toThrow(FilterParameterException::class)
        ->and(Post::$filtersCalled)->toBe(0);
})->with(['s', 's-schema']);

test('relations may be nullable or have more than one return type', function (string $relation) {
    Post::create()->comments()->create(['body' => 'Lorem']);
    Post::create();

    expect(Post::filter(['property' => "$relation.body", 'value' => 'Lorem'])->count())->toBe(1);
})->with(['nullableComments', 'unionComments']);
