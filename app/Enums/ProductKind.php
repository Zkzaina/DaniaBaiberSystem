<?php

namespace App\Enums;

/** INV-04 P1 «نوع المنتج» (BR-066): ready products have stock; made-to-order ones have a lead time. */
enum ProductKind: string
{
    case Ready = 'ready';
    case MadeToOrder = 'made_to_order';

    public function label(): string
    {
        return match ($this) {
            self::Ready => 'جاهز',
            self::MadeToOrder => 'حسب الطلب',
        };
    }

    /** @return array<string, string> value => label, in the prototype's order */
    public static function options(): array
    {
        return array_column(array_map(fn (self $k) => [$k->value, $k->label()], self::cases()), 1, 0);
    }
}
