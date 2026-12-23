<?php

namespace App\Models;

use App\Models\Concerns\ReferenceItem;
use Illuminate\Database\Eloquent\Model;

/** ألوان اللباس (SET-04 · US-009). The colour of each group of the booking team (BR-047). */
class CostumeColor extends Model
{
    use ReferenceItem;

    public const LIST = 'ألوان اللباس';

    /** Records that point at an item (the team colours of bookings, set in US-037-c). */
    public const USED_IN = [['booking_assignments', 'costume_color_id']];

    protected $fillable = ['name', 'color', 'sort', 'is_active'];

    protected function auditFields(): array
    {
        return ['name' => 'الاسم', 'color' => 'عيّنة اللون', 'is_active' => 'الحالة'];
    }
}
