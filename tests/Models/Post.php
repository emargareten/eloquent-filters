<?php

namespace Emargareten\EloquentFilters\Tests\Models;

use Emargareten\EloquentFilters\Filterable;
use Emargareten\EloquentFilters\Filters\DateFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use Filterable;

    protected $guarded = [];

    /**
     * @var string[]
     */
    public array $filterTypes = [
        'content' => 'string',
        'is_published' => 'boolean',
        'published_at' => 'date',
        'reading_time' => 'time',
        'views' => 'number',
        'created_at' => DateFilter::class,
    ];

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * @return HasMany
     */
    public function untypedComments()
    {
        return $this->hasMany(Comment::class);
    }

    public function nullableComments(): ?HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function unionComments(): HasMany|Builder
    {
        return $this->hasMany(Comment::class);
    }

    public function plainComments(): HasMany
    {
        return $this->hasMany(PlainComment::class, 'post_id');
    }

    public function purge(): int
    {
        return static::query()->delete();
    }

    public function filterHasTwentyViews(Builder $query): void
    {
        $query->where('views', '>=', 20);
    }

    public function filterHasViews(Builder $query, string $operator, int $count): void
    {
        $query->where('views', $operator, $count);
    }

    private function filterPopular(Builder $query): void
    {
        $query->where('views', '>=', 100);
    }

    public function filterContentOrViews(Builder $query, string $operator, string $value): void
    {
        $query->where('content', $value)->orWhere('views', $value);
    }

    public function filterBroken(Builder $query): void
    {
        strlen([]); // @phpstan-ignore argument.type, function.resultUnused
    }

    public function filterHasComment(Builder $query, string $operator, string $body): void
    {
        $query->join('comments', 'comments.post_id', '=', 'posts.id')->where('comments.body', $body);
    }

    public function filterMinimumComments(Builder $query, string $operator, int $count): void
    {
        $query->withCount('comments')->groupBy('posts.id')->having('comments_count', '>=', $count);
    }

    public function filterMostViewed(Builder $query): void
    {
        $query->orderByDesc('views')->limit(1);
    }

    public function filterFirstOrSecond(Builder $query): void
    {
        $query->where('views', 1)->union(static::query()->where('views', 2));
    }

    public static int $filtersCalled = 0;

    public function filters(): void
    {
        self::$filtersCalled++;
    }

    public static function filtersSchema(): void
    {
        self::$filtersCalled++;
    }
}
