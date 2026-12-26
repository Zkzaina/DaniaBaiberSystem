<?php

namespace App\Models;

use App\Enums\AutoFill;
use App\Models\Concerns\ReferenceItem;
use Illuminate\Database\Eloquent\Model;

/** تصنيفات التنظيمات (SET-04 · US-009). The columns of the arrangement sheet ORG-02, in «الترتيب» order (BR-040); «تعبئة تلقائية من» follows a booking value (BR-042). */
class OrganizationCategory extends Model
{
    use ReferenceItem;

    public const LIST = 'تصنيفات التنظيمات';

    /** Records that point at an item: booking_organization_values (US-050). */
    public const USED_IN = [['booking_organization_values', 'category_id']];

    protected $fillable = ['name', 'auto_fill', 'sort', 'is_active'];

    protected function casts(): array
    {
        return ['auto_fill' => AutoFill::class];
    }

    protected function auditFields(): array
    {
        return ['name' => 'الاسم', 'auto_fill' => 'تعبئة تلقائية من', 'is_active' => 'الحالة'];
    }
}
