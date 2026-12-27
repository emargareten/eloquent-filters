<?php

namespace Emargareten\EloquentFilters\Tests\Models;

use Emargareten\EloquentFilters\Filterable;
use Illuminate\Database\Eloquent\Model;

class ProtectedTypesPost extends Model
{
    use Filterable;

    protected $table = 'posts';

    protected $guarded = [];

    /**
     * @var string[]
     */
    protected array $filterTypes = [
        'content' => 'string',
    ];
}
