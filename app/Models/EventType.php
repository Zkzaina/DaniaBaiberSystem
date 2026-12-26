<?php

namespace App\Models;

use App\Models\Concerns\ReferenceItem;
use Illuminate\Database\Eloquent\Model;

/** أنواع المناسبات (SET-04 · US-009). Every booking of type «مناسبة» has one (BR-020); the English name shows on the rating page WEB-09. */
class EventType extends Model
{
    use ReferenceItem;

    public const LIST = 'أنواع المناسبات';

    /** Records that point at an item (bookings and reviews). */
    public const USED_IN = [['bookings', 'event_type_id'], ['reviews', 'event_type_id']];

    protected $fillable = ['name', 'name_en', 'sort', 'is_active'];

    protected function auditFields(): array
    {
        return ['name' => 'الاسم', 'name_en' => 'الاسم بالإنجليزية', 'is_active' => 'الحالة'];
    }
}
