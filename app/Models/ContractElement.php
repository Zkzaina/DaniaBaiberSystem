<?php

namespace App\Models;

use App\Models\Concerns\ReferenceItem;
use Illuminate\Database\Eloquent\Model;

/** عناصر الحفل (SET-04 · US-009). The standard party elements of the contract, in «الترتيب» order (BR-044). */
class ContractElement extends Model
{
    use ReferenceItem;

    public const LIST = 'عناصر الحفل';

    /** Records that point at an item: «حذف» refuses a used element with E-807 (US-030). */
    public const USED_IN = [['booking_contract_elements', 'element_id']];

    protected $fillable = ['name', 'sort', 'is_active'];

    protected function auditFields(): array
    {
        return ['name' => 'الاسم', 'is_active' => 'الحالة'];
    }
}
