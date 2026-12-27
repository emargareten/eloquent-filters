<?php

namespace Emargareten\EloquentFilters\Tests\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A model without the Filterable trait.
 */
class PlainComment extends Model
{
    protected $table = 'comments';

    protected $guarded = [];
}
