<?php

use Emargareten\EloquentFilters\Exceptions\FilterParameterException;
use Emargareten\EloquentFilters\Tests\Models\Comment;
use Emargareten\EloquentFilters\Tests\Models\Post;

/**
 * @param  array<int|string, mixed>  $filter
 * @return array<int, mixed>
 */
function matchingViews(array $filter): array
{
    return Post::filter($filter)->orderBy('views')->pluck('views')->all();
}

test('negate returns exactly the rows the filter does not match', function (array $filter) {
    Post::create(['views' => 1, 'content' => 'Lorem']);
    Post::create(['views' => 2, 'content' => 'Ipsum']);
    Post::create(['views' => 3, 'content' => null]);
    Post::create(['views' => 40, 'content' => 'Lorem']);

    $matched = matchingViews($filter);
    $negated = matchingViews([...$filter, 'negate' => true]);

    expect(array_intersect($matched, $negated))->toBe([])
        ->and([...$matched, ...$negated])->toEqualCanonicalizing([1, 2, 3, 40]);
})->with([
    'equal' => [['property' => 'content', 'value' => 'Lorem']],
    'not-equal' => [['property' => 'content', 'operator' => 'not-equal', 'value' => 'Lorem']],
    'exists' => [['property' => 'content', 'operator' => 'exists']],
    'not-exists' => [['property' => 'content', 'operator' => 'not-exists']],
    'contains' => [['property' => 'content', 'operator' => 'contains', 'value' => 'ore']],
    'in' => [['property' => 'content', 'operator' => 'in', 'value' => ['Lorem', 'Ipsum']]],
    'greater-than' => [['property' => 'views', 'operator' => 'greater-than', 'value' => 2]],
    'custom filter' => [['property' => 'has-twenty-views']],
    'custom filter with or' => [['property' => 'content-or-views', 'value' => 'Lorem']],
]);

test('negate accepts request strings', function () {
    Post::create(['views' => 1]);
    Post::create(['views' => 2]);

    expect(matchingViews(['property' => 'views', 'value' => 1, 'negate' => 'true']))->toBe([2])
        ->and(matchingViews(['property' => 'views', 'value' => 1, 'negate' => 'false']))->toBe([1]);
});

test('negate keeps bindings in order next to other filters', function () {
    Post::create(['views' => 1, 'content' => 'Lorem']);
    Post::create(['views' => 2, 'content' => 'Lorem']);
    Post::create(['views' => 3, 'content' => 'Lorem']);

    expect(matchingViews([
        ['property' => 'content', 'value' => 'Lorem'],
        ['property' => 'views', 'value' => 2, 'negate' => true],
        [
            ['property' => 'views', 'value' => 3],
            ['property' => 'views', 'operator' => 'between', 'value' => [2, 9], 'negate' => true],
        ],
    ]))->toBe([1, 3]);
});

test('negate with dot notation excludes models with a matching relation', function () {
    $matching = Post::create(['views' => 1]);
    $matching->comments()->create(['body' => 'Lorem']);
    $matching->comments()->create(['body' => 'Ipsum']);
    Post::create(['views' => 2])->comments()->create(['body' => 'Ipsum']);
    Post::create(['views' => 3]);

    $dotted = ['property' => 'comments.body', 'operator' => 'equal', 'value' => 'Lorem', 'negate' => true];
    $array = ['property' => 'comments', 'operator' => ['property' => 'body', 'value' => 'Lorem'], 'negate' => true];

    expect(matchingViews($dotted))->toBe([2, 3])
        ->and(matchingViews($array))->toBe([2, 3]);
});

test('negate with nested dot notation applies to the last relation', function () {
    $post = Post::create();
    $post->comments()->create(['body' => 'Lorem']);
    $comment = $post->comments()->create(['body' => 'Ipsum']);
    Post::create()->comments()->create(['body' => 'Ipsum']);

    $dotted = ['property' => 'post.comments.body', 'value' => 'Lorem', 'negate' => true];
    $array = ['property' => 'post.comments', 'operator' => ['property' => 'body', 'value' => 'Lorem'], 'negate' => true];

    expect(Comment::filter($dotted)->pluck('id')->all())->toBe([$comment->getKey() + 1])
        ->and(Comment::filter($array)->pluck('id')->all())->toBe([$comment->getKey() + 1]);
});

test('filters that need more than where clauses cannot be negated', function (array $filter) {
    expect(fn () => Post::filter($filter))->not->toThrow(FilterParameterException::class)
        ->and(fn () => Post::filter([...$filter, 'negate' => true]))->toThrow(FilterParameterException::class, 'negated');
})->with([
    'join' => [['property' => 'has-comment', 'value' => 'Lorem']],
    'having' => [['property' => 'minimum-comments', 'value' => 1]],
    'limit' => [['property' => 'most-viewed']],
    'union' => [['property' => 'first-or-second']],
]);
