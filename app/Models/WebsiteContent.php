<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One tab of SET-12 (US-018): its fields as JSON. Read through App\Support\WebsiteContent. */
class WebsiteContent extends Model
{
    protected $table = 'website_content';

    protected $fillable = ['section', 'content', 'version', 'updated_by'];

    protected function casts(): array
    {
        return ['content' => 'array', 'version' => 'integer'];
    }
}
