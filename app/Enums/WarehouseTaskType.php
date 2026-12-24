<?php

namespace App\Enums;

/** warehouse_tasks.type (FSD 6.7.1). */
enum WarehouseTaskType: string
{
    case Prep = 'prep';
    case Return = 'return';

    public function label(): string
    {
        return match ($this) {
            self::Prep => 'مهمة تجهيز',
            self::Return => 'مهمة إرجاع',
        };
    }
}
