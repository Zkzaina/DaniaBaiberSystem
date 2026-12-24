<?php

namespace Tests\Support;

use App\Support\WebsiteCatalogue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A stand-in catalogue item for US-018 until the catalogue is built (US-023 services first): a temporary table
 * (no implicit commit, so RefreshDatabase still rolls back) registered as a WebsiteCatalogue source.
 */
class FakeCatalogueItem extends Model
{
    protected $table = 'fake_catalogue_items';

    protected $guarded = [];

    public $timestamps = false;

    /** The real sources (services since US-023), put back by uninstall(). */
    private static array $realSources = [];

    protected function casts(): array
    {
        return ['show_on_website' => 'boolean'];
    }

    public function scopeOnWebsite(Builder $q): void
    {
        $q->where('show_on_website', true);
    }

    public static function install(): void
    {
        Schema::create('fake_catalogue_items', function (Blueprint $t) {
            $t->temporary();
            $t->id();
            $t->string('name');
            $t->string('name_en')->nullable();
            $t->boolean('show_on_website')->default(true);
        });
        self::$realSources = WebsiteCatalogue::$sources;
        WebsiteCatalogue::$sources = ['service' => ['خدمة', self::class]];
    }

    public static function uninstall(): void
    {
        WebsiteCatalogue::$sources = self::$realSources;
    }
}
