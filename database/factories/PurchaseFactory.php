<?php

namespace Database\Factories;

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PurchaseStatus;
use App\Models\Payable;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A purchase order with a fake number (PO-9…: factories never touch the counter). withLines() adds lines and
 * the supplier's payable, as SUP-05 does.
 *
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    protected $model = Purchase::class;

    public function definition(): array
    {
        return [
            'number' => 'PO-9'.fake()->unique()->numberBetween(100, 999).'-'.fake()->unique()->numberBetween(1000, 9999),
            'supplier_id' => Supplier::factory(),
            'order_date' => now()->toDateString(),
            'expected_date' => now()->addDays(3)->toDateString(),
            'status' => PurchaseStatus::Awaiting,
            'total_fils' => 0,
            'created_by' => User::factory(),
        ];
    }

    /** @param list<array{0: Product, 1: int, 2: int}> $lines [product, qty, unit cost fils] */
    public function withLines(array $lines, int $paidFils = 0): static
    {
        return $this->afterCreating(function (Purchase $p) use ($lines, $paidFils) {
            $total = 0;
            foreach ($lines as $i => [$product, $qty, $unit]) {
                $p->lines()->create(['product_id' => $product->id, 'qty' => $qty, 'unit_cost_fils' => $unit, 'total_fils' => $qty * $unit, 'sort' => $i + 1]);
                $total += $qty * $unit;
            }
            $p->forceFill(['total_fils' => $total])->saveQuietly();
            Payable::create([
                'type' => PayableType::Purchase, 'supplier_id' => $p->supplier_id, 'purchase_id' => $p->id,
                'description' => 'أمر شراء '.$p->number, 'amount_fils' => $total, 'paid_fils' => $paidFils,
                'due_date' => $p->expected_date, 'status' => $paidFils >= $total && $total > 0 ? PayableStatus::Paid : PayableStatus::Due,
            ]);
        });
    }

    public function received(): static
    {
        return $this->state(['status' => PurchaseStatus::Received, 'received_at' => now()]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => PurchaseStatus::Cancelled, 'cancelled_at' => now()]);
    }
}
