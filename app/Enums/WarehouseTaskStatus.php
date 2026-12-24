<?php

namespace App\Enums;

/**
 * warehouse_tasks.status (FSD 6.7.1): a prep task is new → ready, a return task is awaiting → returned;
 * both can be suspended or cancelled.
 */
enum WarehouseTaskStatus: string
{
    case New = 'new';
    case Ready = 'ready';
    case Awaiting = 'awaiting';
    case Returned = 'returned';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'جديدة',
            self::Ready => 'جاهزة',
            self::Awaiting => 'بانتظار الإرجاع',
            self::Returned => 'تم الإرجاع',
            self::Suspended => 'معلّقة',
            self::Cancelled => 'ملغاة',
        };
    }
}
