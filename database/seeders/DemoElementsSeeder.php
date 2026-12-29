<?php

namespace Database\Seeders;

use App\Models\ContractElement;
use Illuminate\Database\Seeder;

/**
 * The ten «عناصر الحفل» of the prototype (DB.ref.elements), for a test or demo database: `php artisan db:seed --class=DemoElementsSeeder`.
 *
 * Not in DatabaseSeeder and not in the workbook of `demo:load`: the team's own list is kept in SET-04, so this runs only
 * where someone asks for it, and it adds only the names that are missing. The prototype's names are kept as they are
 * («طبال», not «طبالة»).
 */
class DemoElementsSeeder extends Seeder
{
    /** The prototype's order. */
    public const NAMES = ['تصوير', 'ستيج', 'كوشة', 'طبال', 'زفة', 'دي جي', 'إضاءة', 'ضيافة', 'كيك', 'بوكيه العروس'];

    public function run(): void
    {
        foreach (self::NAMES as $i => $name) {
            ContractElement::query()->firstOrCreate(['name' => $name], ['sort' => $i + 1, 'is_active' => true]);
        }
    }
}
