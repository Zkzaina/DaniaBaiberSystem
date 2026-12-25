<?php

namespace App\Models;

use App\Models\Concerns\ReferenceItem;
use Illuminate\Database\Eloquent\Model;

/** أنواع المخالفات (SET-04 · US-009). Fine lines on a booking (BR-082), with an optional default amount (A-42). */
class ViolationType extends Model
{
    use ReferenceItem;

    public const LIST = 'أنواع المخالفات';

    /** Records that point at an item (later: booking_fines, added by the story that builds them). */
    public const USED_IN = [['booking_fines', 'violation_type_id']];

    protected $fillable = ['name', 'default_amount_fils', 'sort', 'is_active'];

    protected function casts(): array
    {
        return ['default_amount_fils' => 'integer'];
    }

    protected function auditFields(): array
    {
        return ['name' => 'الاسم', 'default_amount_fils' => 'المبلغ الافتراضي', 'is_active' => 'الحالة'];
    }
}
