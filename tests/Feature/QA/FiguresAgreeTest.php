<?php

/*
 * QA: the same money and stock, counted in two ways on the shared demo data, before and after every running booking is cancelled.
 */

use App\Enums\BookingStatus;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Payable;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use App\Support\BookingCancellation;
use App\Support\BookingProfit;
use App\Support\CashBox;
use App\Support\CustomerStats;
use App\Support\DemoData;
use App\Support\Reports\RevenueReport;
use App\Support\RevenueEntries;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    foreach (['فرع السوق', 'فرع المول'] as $i => $name) {
        Branch::create(['name' => $name, 'sort' => $i + 1]);
    }
    DemoData::load(__DIR__.'/../../../docs/demo-data/demo-data.xlsx', 'Test12345');
});
afterEach(fn () => Settings::forget());

/** What does not agree, in words. */
function disagreements(): array
{
    $bad = [];
    foreach (Booking::query()->get() as $b) {
        if ((int) $b->paid_fils !== BookingBalance::paid($b)) {
            $bad[] = "{$b->number}: paid column {$b->paid_fils}, payments ".BookingBalance::paid($b);
        }
        if ((int) $b->fines_fils !== BookingBalance::activeFines($b)) {
            $bad[] = "{$b->number}: fines";
        }
        if ((int) $b->remaining_fils !== BookingBalance::remaining($b)) {
            $bad[] = "{$b->number}: remaining column {$b->remaining_fils}, counted ".BookingBalance::remaining($b);
        }
        if (BookingProfit::of($b)['total'] !== BookingProfit::forMany(collect([$b]))[$b->id]['total']) {
            $bad[] = "{$b->number}: profit of the page and of the report";
        }
    }

    // the boxes day by day, and the report of the same days
    $from = CarbonImmutable::parse(Transaction::query()->min('box_date'), AmmanTime::ZONE);
    $to = CarbonImmutable::parse(Transaction::query()->max('box_date'), AmmanTime::ZONE);
    foreach (Branch::query()->pluck('id') as $branch) {
        $sum = ['in' => 0, 'pending' => 0, 'out' => 0];
        for ($day = $from; $day <= $to; $day = $day->addDay()) {
            $total = CashBox::summary($branch, $day)['total'];
            foreach ($sum as $k => $v) {
                $sum[$k] = $v + $total[$k];
            }
        }
        $cards = RevenueReport::build($from, $to, $branch, false, [])['cards'];
        if ([$sum['in'], $sum['pending'], $sum['out']] !== [$cards['received'], $cards['pending'], $cards['paid']]) {
            $bad[] = "branch $branch: boxes ".json_encode($sum).' report '.json_encode($cards);
        }
    }

    foreach (Payable::query()->get() as $p) {
        $paid = (int) Transaction::query()->where('payable_id', $p->id)->where('status', TransactionStatus::Confirmed->value)->sum('amount_fils');
        if ((int) $p->paid_fils !== $paid || $p->paid_fils > $p->amount_fils) {
            $bad[] = "payable {$p->id}: paid {$p->paid_fils}, movements $paid, amount {$p->amount_fils}";
        }
    }
    foreach ([InventoryItem::class, Product::class] as $model) {
        foreach ($model::query()->get() as $row) {
            $moved = (int) InventoryMovement::query()->where('movable_type', $row->getMorphClass())->where('movable_id', $row->id)->sum('qty_change');
            if ((int) $row->quantity !== $moved || $row->quantity < 0) {
                $bad[] = "{$row->name}: quantity {$row->quantity}, movements $moved";
            }
        }
    }
    foreach (Customer::query()->get() as $c) {
        if (CreditEntry::query()->where('customer_id', $c->id)->get()->sum(fn ($e) => $e->direction === 'in' || ($e->direction->value ?? '') === 'in' ? $e->amount_fils : -$e->amount_fils) !== CustomerStats::credit($c)) {
            $bad[] = "{$c->name}: credit";
        }
    }

    return $bad;
}

it('QA the figures agree on the demo data', function () {
    expect(disagreements())->toBe([]);
});

it('QA the figures still agree after every pending entry is confirmed and every running booking is cancelled', function () {
    $by = User::query()->where('role', 'admin')->first();
    foreach (Transaction::query()->where('direction', 'in')->where('status', TransactionStatus::Pending->value)->get() as $tx) {
        RevenueEntries::confirm($tx->id, $by);
    }
    expect(disagreements())->toBe([]);

    foreach (Booking::query()->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Postponed->value])->get() as $b) {
        BookingCancellation::cancel($b->fresh(), (int) $b->fresh()->version, 'تجربة', $by);
    }
    expect(Booking::query()->where('status', BookingStatus::Confirmed->value)->count())->toBe(0)
        ->and(disagreements())->toBe([]);
});
