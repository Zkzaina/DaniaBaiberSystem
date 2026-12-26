<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One category line of an arrangement (ORG-01 «سطر التصنيف»): the category and its text. */
class BookingOrganizationValue extends Model
{
    protected $fillable = ['organization_id', 'category_id', 'value'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(BookingOrganization::class, 'organization_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(OrganizationCategory::class, 'category_id');
    }
}
