<?php

namespace Database\Factories;

use App\Enums\LineType;
use App\Models\Booking;
use App\Models\BookingItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An «other request» line by default (no catalogue row). States: ofType(), externalItem(), childOf().
 * Catalogue lines keep ref_id empty until the catalogue stories (US-023 to US-027) give them real rows.
 *
 * @extends Factory<BookingItem>
 */
class BookingItemFactory extends Factory
{
    protected $model = BookingItem::class;

    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'line_type' => LineType::OtherRequest,
            'name_snapshot' => 'طلب إضافي',
            'qty' => 1,
            'unit_price_fils' => 25_000,
            'total_fils' => fn (array $a) => $a['qty'] * $a['unit_price_fils'],
        ];
    }

    public function ofType(LineType $type): static
    {
        return $this->state(['line_type' => $type]);
    }

    /** Supplier stock («external_item»): cost, pickup and return dates (BKG-08 fields 10–14). */
    public function externalItem(): static
    {
        return $this->state([
            'line_type' => LineType::ExternalItem,
            'name_snapshot' => 'غرض من مورد',
            'cost_fils' => 10_000,
            'supplier_receive_at' => now()->addDays(9),
            'supplier_return_at' => now()->addDays(11),
        ]);
    }

    /** A line inside a package line («ضمن الباقة», price 0). */
    public function childOf(BookingItem $package): static
    {
        return $this->state([
            'booking_id' => $package->booking_id,
            'parent_line_id' => $package->id,
            'line_type' => LineType::Service,
            'unit_price_fils' => 0,
        ]);
    }
}
