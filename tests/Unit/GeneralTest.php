<?php

use Emargareten\EloquentFilters\Exceptions\FilterParameterException;
use Emargareten\EloquentFilters\Filterable;
use Emargareten\EloquentFilters\Tests\Models\Comment;
use Emargareten\EloquentFilters\Tests\Models\HookedPost;
use Emargareten\EloquentFilters\Tests\Models\Post;
use Emargareten\EloquentFilters\Tests\Models\ProtectedTypesPost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

test('can pass multiple filters as nested array', function () {
    Post::create(['content' => 'Lorem ipsum dolor sit amet.']);
    Post::create(['content' => 'Ipsum dolor sit amet.']);
    Post::create(['content' => null]);

    expect(Post::filter([
        [
            'property' => 'content',
            'operator' => 'exists',
        ],
        [
            'property' => 'content',
            'operator' => 'contains',
            'value' => 'Lorem',
        ],
    ])->count())->toBe(1);
});

test('can pass single filter as top level array', function () {
    Post::create(['content' => 'Lorem ipsum dolor sit amet.']);
    Post::create(['content' => null]);

    expect(Post::filter([
        'property' => 'content',
        'operator' => 'exists',
    ])->count())->toBe(1);
});

test('missing operator falls back to string:equal', function () {
    Post::create(['content' => 'Lorem ipsum dolor sit amet.']);
    Post::create(['content' => 'Ipsum dolor sit amet.']);

    expect(Post::filter([
        'property' => 'content',
        'value' => 'Lorem ipsum dolor sit amet.',
    ])->count())->toBe(1);
});

test('missing parameters exception', function () {
    Post::create(['content' => 'Lorem ipsum dolor sit amet.']);

    Post::filter([
        'operator' => 'contains',
        'value' => 'Lorem',
    ])->count();
})->throws(FilterParameterException::class);

test('type prefix overrides defined type', function () {
    Post::create(['content' => '500']);
    Post::create(['content' => '1500']);

    expect(Post::filter([
        'property' => 'content',
        'operator' => 'number:between',
        'value' => [1000, 2000],
    ])->count())->toBe(1);
});

test('can use fqcn in filterTypes', function () {
    Post::create(['created_at' => '2020-01-01']);
    Post::create(['created_at' => '2021-01-01']);

    expect(Post::filter([
        'property' => 'created_at',
        'operator' => 'between',
        'value' => ['2020-01-01', '2020-12-31'],
    ])->count())->toBe(1);
});

test('can apply filters on relations using dot notation', function () {
    $post = Post::create(['content' => 'Lorem ipsum dolor sit amet.']);
    $post->comments()->create(['body' => 'Lorem ipsum dolor sit amet.']);

    $post2 = Post::create(['content' => 'Ipsum dolor sit amet.']);
    $post2->comments()->create(['body' => 'Ipsum dolor sit amet.']);

    expect(Post::filter([
        'property' => 'comments.body',
        'operator' => 'contains',
        'value' => 'Lorem',
    ])->count())->toBe(1)
        ->and(Comment::filter([
            'property' => 'post.content',
            'operator' => 'contains',
            'value' => 'Lorem',
        ])->count())
        ->toBe(1);
});

test('can apply filters on relations using array', function () {
    $post = Post::create(['content' => 'Lorem ipsum dolor sit amet.']);
    $post->comments()->create([
        'body' => 'Lorem ipsum dolor sit amet.',
        'created_at' => '2020-01-01 00:00:00',
    ]);

    $post2 = Post::create(['content' => 'Lorem ipsum dolor sit amet.']);
    $post2->comments()->create([
        'body' => 'Lorem ipsum dolor sit amet.',
        'created_at' => '2021-01-01 00:00:00',
    ]);

    $post3 = Post::create(['content' => 'Ipsum dolor sit amet.']);
    $post3->comments()->create([
        'body' => 'Ipsum dolor sit amet.',
    ]);

    expect(Post::filter([
        'property' => 'comments',
        'operator' => [
            'property' => 'body',
            'operator' => 'contains',
            'value' => 'Lorem',
        ],
    ])->count())->toBe(2)
        ->and(Post::filter([
            'property' => 'comments',
            'operator' => [
                [
                    'property' => 'body',
                    'operator' => 'contains',
                    'value' => 'Lorem',
                ],
                [
                    'property' => 'created_at',
                    'operator' => 'date:greater-than-or-equal',
                    'value' => '2021-01-01',
                ],
            ],
        ])->count())
        ->toBe(1);
});

test('can apply negative filters on relations using array', function () {
    $post = Post::create(['content' => 'Lorem ipsum dolor sit amet.']);
    $post->comments()->create([
        'body' => 'Lorem ipsum dolor sit amet.',
        'created_at' => '2020-01-01 00:00:00',
    ]);

    $post2 = Post::create(['content' => 'Lorem ipsum dolor sit amet.']);
    $post2->comments()->create([
        'body' => 'Lorem ipsum dolor sit amet.',
        'created_at' => '2021-01-01 00:00:00',
    ]);

    $post3 = Post::create(['content' => 'Ipsum dolor sit amet.']);
    $post3->comments()->create([
        'body' => 'Ipsum dolor sit amet.',
    ]);

    expect(Post::filter([
        'property' => 'comments',
        'operator' => [
            'property' => 'body',
            'operator' => 'contains',
            'value' => 'Lorem',
        ],
        'negate' => true,
    ])->count())->toBe(1)
        ->and(Post::filter([
            'property' => 'comments',
            'operator' => [
                [
                    'property' => 'body',
                    'operator' => 'contains',
                    'value' => 'Lorem',
                ],
                [
                    'property' => 'created_at',
                    'operator' => 'date:greater-than-or-equal',
                    'value' => '2021-01-01',
                ],
            ],
            'negate' => true,
        ])->count())
        ->toBe(2);
});

test('dynamic filter on model', function () {
    Post::create(['views' => 10]);
    Post::create(['views' => 20]);
    Post::create(['views' => 30]);

    expect(Post::filter([
        'property' => 'has-twenty-views',
    ])->count())->toBe(2);
});

test('dynamic filter with value and operator on model', function () {
    Post::create(['views' => 10]);
    Post::create(['views' => 20]);
    Post::create(['views' => 30]);

    expect(Post::filter([
        'property' => 'has-views',
        'operator' => '>=',
        'value' => 20,
    ])->count())->toBe(2);
});

test('dynamic filter on relation model', function () {
    Post::create(['views' => 10])->comments()->create();
    Post::create(['views' => 20])->comments()->create();

    expect(Comment::filter([
        'property' => 'post.has-twenty-views',
    ])->count())->toBe(1);
});

test('dynamic filter on nested relation model', function () {
    Post::create(['views' => 10])->comments()->create();
    Post::create(['views' => 20])->comments()->create();

    expect(Comment::filter([
        'property' => 'post.comments.post.has-twenty-views',
    ])->count())->toBe(1);
});

test('can filter a self relation', function () {
    $post = Post::create();
    $parent = $post->comments()->create(['body' => 'parent']);
    $child = $post->comments()->create(['body' => 'child', 'parent_id' => $parent->getKey()]);
    $grandchild = $post->comments()->create(['body' => 'grandchild', 'parent_id' => $child->getKey()]);

    expect(Comment::filter(['property' => 'replies.body', 'value' => 'child'])->pluck('id')->all())->toBe([$parent->getKey()])
        ->and(Comment::filter(['property' => 'parent.body', 'value' => 'child'])->pluck('id')->all())->toBe([$grandchild->getKey()])
        ->and(Comment::filter(['property' => 'replies.replies.body', 'value' => 'grandchild'])->pluck('id')->all())->toBe([$parent->getKey()])
        ->and(Comment::filter(['property' => 'replies', 'operator' => ['property' => 'body', 'value' => 'child']])->pluck('id')->all())->toBe([$parent->getKey()]);
});

test('invalid filters throw a filter parameter exception', function (array $filter) {
    Post::filter($filter)->count();
})->with([
    'array for a string' => [['property' => 'content', 'value' => ['a']]],
    'missing value' => [['property' => 'content', 'operator' => 'contains']],
    'array for a number' => [['property' => 'views', 'value' => ['a']]],
    'string for a list' => [['property' => 'content', 'operator' => 'in', 'value' => 'a']],
    'string for a range' => [['property' => 'views', 'operator' => 'between', 'value' => '1']],
    'empty range' => [['property' => 'views', 'operator' => 'between', 'value' => []]],
    'empty date range' => [['property' => 'created_at', 'operator' => 'not-between', 'value' => []]],
    'nested range' => [['property' => 'views', 'operator' => 'between', 'value' => [[1], [2]]]],
    'custom filter value' => [['property' => 'has-views', 'operator' => '>=', 'value' => 'many']],
    'array property' => [['property' => ['content'], 'value' => 'a']],
    'numeric operator' => [['property' => 'content', 'operator' => 5, 'value' => 'a']],
    'unknown operator' => [['property' => 'content', 'operator' => 'nope', 'value' => 'a']],
    'unknown type' => [['property' => 'content', 'operator' => 'nope:equal', 'value' => 'a']],
    'unknown property' => [['property' => 'nope', 'value' => 'a']],
    'filter that is not an array' => [['content']],
    'grouped filter that is not an array' => [[['content']]],
])->throws(FilterParameterException::class);

test('the message for an invalid value does not reveal the code behind it', function () {
    try {
        Post::filter(['property' => 'created_at', 'value' => ['a']]);
    } catch (FilterParameterException $e) {
        expect($e->getMessage())->toBe('Invalid filter parameter `$value`: must be of type DateTimeInterface|string, array given')
            ->and($e->getPrevious())->toBeInstanceOf(TypeError::class);

        return;
    }

    $this->fail('No exception was thrown.'); // @phpstan-ignore method.notFound
});

test('type errors inside a custom filter are not hidden', function () {
    Post::filter(['property' => 'broken'])->count();
})->throws(TypeError::class, 'strlen');

test('filter types and custom filters may be non public', function () {
    Post::create(['content' => 'Lorem', 'views' => 100]);
    Post::create(['content' => 'Ipsum', 'views' => 10]);

    expect(ProtectedTypesPost::filter(['property' => 'content', 'value' => 'Lorem'])->count())->toBe(1)
        ->and(Post::filter(['property' => 'popular'])->count())->toBe(1);
});

test('a model without filter types can still use custom filters', function () {
    $model = new class extends Model
    {
        use Filterable;

        protected $table = 'posts';

        public function filterViewed(Builder $query): void
        {
            $query->where('views', '>', 0);
        }
    };

    Post::create(['views' => 1]);
    Post::create(['views' => 0]);

    expect($model->newQuery()->filter(['property' => 'viewed'])->count())->toBe(1)
        ->and(fn () => $model->newQuery()->filter(['property' => 'views', 'value' => 1]))
        ->toThrow(FilterParameterException::class);
});

test('filter types can come from an accessor', function () {
    HookedPost::create(['content' => 'Lorem']);
    HookedPost::create(['content' => 'Ipsum']);

    expect(HookedPost::filter(['property' => 'content', 'value' => 'Lorem'])->count())->toBe(1);
});

test('a model can override how filter classes and closures are resolved', function () {
    HookedPost::create(['content' => 'LOREM', 'views' => 5]);
    HookedPost::create(['content' => 'other', 'views' => 1]);

    expect(HookedPost::filter(['property' => 'views', 'operator' => 'greater-than', 'value' => 2])->count())->toBe(1)
        ->and(HookedPost::filter(['property' => 'content', 'operator' => 'shouts', 'value' => 'lorem'])->count())->toBe(1)
        ->and(fn () => HookedPost::filter(['property' => 'content', 'operator' => 'shouts', 'value' => ['x']]))
        ->toThrow(FilterParameterException::class)
        ->and(fn () => HookedPost::filter(['property' => 'content', 'operator' => 'nope:equal', 'value' => 'x']))
        ->toThrow(FilterParameterException::class);
});
