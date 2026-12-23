<?php

namespace App\Models;

use App\Models\Concerns\ReferenceItem;
use Illuminate\Database\Eloquent\Model;

/** عناصر الحفل (SET-04 · US-009). The standard party elements of the contract, in «الترتيب» order (BR-044). */
class ContractElement extends Model
{
    use ReferenceItem;

    public const LIST = 'عناصر الحفل';

    /** Records that point at an item (later: booking_contract_elements, added by the story that builds them). */
    public const USED_IN = [];

    protected $fillable = ['name', 'sort', 'is_active'];

    protected function auditFields(): array
    {
        return ['name' => 'الاسم', 'is_active' => 'الحالة'];
    }
}
