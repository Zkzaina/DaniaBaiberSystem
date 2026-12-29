<?php

namespace App\Support\Search;

use Illuminate\Database\Eloquent\Model;

/** One row of a NamedGroup: a number and a name, read only. */
final class SearchRow extends Model
{
    public $timestamps = false;
}
