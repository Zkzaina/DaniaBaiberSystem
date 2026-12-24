<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * The website settings of a catalogue row (FSD 6.7; BR-170, BR-171): «يظهر على الموقع», «طريقة عرض السعر»
 * (السعر، ابتداءً من، إخفاء) and «السعر المعروض». Shared by services, koshas, packages and products.
 * A row is on the website only when the switch is on and it is active (gaps log, WF-83); deleted rows never are.
 */
trait HasWebsiteSettings
{
    /** price_display value => label, in the prototype's order. */
    public const PRICE_DISPLAYS = ['price' => 'السعر', 'from' => 'ابتداءً من', 'hide' => 'إخفاء'];

    public function initializeHasWebsiteSettings(): void
    {
        $this->casts['show_on_website'] = 'boolean';
        $this->casts['display_price_fils'] = 'integer';
    }

    /** What App\Support\WebsiteCatalogue and the public pages read. */
    public function scopeOnWebsite(Builder $q): void
    {
        $q->where($this->qualifyColumn('show_on_website'), true)->where($this->qualifyColumn('is_active'), true);
    }

    public function isOnWebsite(): bool
    {
        return $this->show_on_website && $this->is_active && ! $this->trashed();
    }
}
