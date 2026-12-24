<?php

namespace App\Models;

use App\Models\Concerns\ReferenceItem;
use Illuminate\Database\Eloquent\Model;

/** أدوار الفري لانسرز (SET-04 · US-009). The role of a person in a booking team (BR-050, BR-054). */
class FreelancerRole extends Model
{
    use ReferenceItem;

    public const LIST = 'أدوار الفري لانسرز';

    /** Records that point at an item: team roles, and the roles of each freelancer (US-021). */
    public const USED_IN = [['booking_assignments', 'role_id'], ['freelancer_role_fees', 'role_id']];

    protected $fillable = ['name', 'sort', 'is_active'];

    protected function auditFields(): array
    {
        return ['name' => 'الاسم', 'is_active' => 'الحالة'];
    }
}
