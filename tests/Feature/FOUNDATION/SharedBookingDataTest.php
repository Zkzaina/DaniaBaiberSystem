<?php

/*
 * FOUNDATION · shared booking data (tables only): customers, bookings, booking_items, booking_payments,
 * transactions, payables, booking_assignments and booking_number_counters, with their models, relations,
 * casts and factories. No screen, rule or status change is built here; each story adds its own.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Payable;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('FOUNDATION AC-2 every factory creates a valid row', function () {
    $rows = [
        Customer::factory()->create(),
        Booking::factory()->create(),
        BookingItem::factory()->create(),
        BookingPayment::factory()->create(),
        Transaction::factory()->create(),
        Payable::factory()->create(),
        BookingAssignment::factory()->create(),
    ];

    foreach ($rows as $row) {
        expect($row->exists)->toBeTrue()
            ->and($row->fresh())->not->toBeNull();
    }

    $booking = Booking::first();
    expect($booking->type)->toBe(BookingType::Event)
        ->and($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->customer)->toBeInstanceOf(Customer::class)
        ->and($booking->number)->toMatch('/^DB-2026-9\d{3,}$/')
        ->and(DB::table('booking_number_counters')->count())->toBe(0);
});

it('FOUNDATION AC-2 every factory state creates a valid row', function () {
    expect(Customer::factory()->withoutPhone()->create()->phone)->toBeNull();

    foreach (['draft' => [BookingType::Event, BookingStatus::Draft], 'event' => [BookingType::Event, BookingStatus::Confirmed],
        'rental' => [BookingType::Rental, BookingStatus::Confirmed], 'henna' => [BookingType::Henna, BookingStatus::Confirmed],
        'sale' => [BookingType::Sale, BookingStatus::Confirmed]] as $state => [$type, $status]) {
        $b = Booking::factory()->{$state}()->create()->fresh();
        expect($b->type)->toBe($type)->and($b->status)->toBe($status);
    }
    $rental = Booking::factory()->rental()->create();
    expect($rental->return_at->gt($rental->delivery_at))->toBeTrue();
    expect(Booking::factory()->status('postponed')->create()->fresh()->status)->toBe(BookingStatus::Postponed);

    $kosha = BookingItem::factory()->ofType(LineType::Kosha)->create();
    $external = BookingItem::factory()->externalItem()->create();
    $package = BookingItem::factory()->ofType(LineType::Package)->create();
    $inside = BookingItem::factory()->childOf($package)->create();
    expect($kosha->fresh()->line_type)->toBe(LineType::Kosha)
        ->and($external->fresh()->cost_fils)->toBe(10_000)
        ->and($inside->fresh()->parent_line_id)->toBe($package->id)
        ->and($inside->total_fils)->toBe(0);

    expect(BookingPayment::factory()->method(PaymentMethod::Bank)->kind(PaymentKind::Completion)->create()->fresh())
        ->method->toBe(PaymentMethod::Bank)
        ->kind->toBe(PaymentKind::Completion);

    expect(Transaction::factory()->out()->create()->fresh()->direction)->toBe(TransactionDirection::Out)
        ->and(Transaction::factory()->confirmed()->create()->fresh()->confirmer)->toBeInstanceOf(User::class)
        ->and(Transaction::factory()->cancelled()->create()->fresh()->status)->toBe(TransactionStatus::Cancelled);
    $booking = Booking::factory()->create();
    expect(Transaction::factory()->forBooking($booking)->create()->branch_id)->toBe($booking->branch_id);

    $paidPayable = Payable::factory()->paid()->create()->fresh();
    expect(Payable::factory()->externalPayment()->create()->fresh()->type)->toBe(PayableType::ExternalPayment)
        ->and(Payable::factory()->userAssignment()->create()->fresh()->user)->toBeInstanceOf(User::class)
        ->and($paidPayable->status)->toBe(PayableStatus::Paid)
        ->and($paidPayable->paid_fils)->toBe(40_000)
        ->and(Payable::factory()->cancelled()->create()->fresh()->canceller)->toBeInstanceOf(User::class);

    expect(BookingAssignment::factory()->confirmed()->create()->fresh())
        ->confirmation_status->toBe(ConfirmationStatus::Confirmed)
        ->confirmer->toBeInstanceOf(User::class);
    $paid = BookingAssignment::factory()->withPayable(30_000)->create()->fresh();
    expect($paid->payable->amount_fils)->toBe(30_000)
        ->and($paid->payable->user_id)->toBe($paid->user_id)
        ->and($paid->payable->booking_id)->toBe($paid->booking_id);
});

it('FOUNDATION AC-3 every relation returns the related model, both ways', function () {
    $booking = Booking::factory()->create();
    $line = BookingItem::factory()->externalItem()->create(['booking_id' => $booking->id]);
    $supplierCost = Payable::factory()->create(['type' => PayableType::ExternalStock, 'booking_id' => $booking->id]);
    $line->update(['payable_id' => $supplierCost->id]);
    $package = BookingItem::factory()->ofType(LineType::Package)->create(['booking_id' => $booking->id]);
    $inside = BookingItem::factory()->childOf($package)->create();
    $payment = BookingPayment::factory()->create(['booking_id' => $booking->id]);
    $team = BookingAssignment::factory()->withPayable()->create(['booking_id' => $booking->id]);
    $payout = Transaction::factory()->out()->forBooking($booking)->create(['payable_id' => $team->payable_id, 'kind' => 'payable']);
    $booking->update(['cancelled_by' => $booking->created_by, 'cancelled_at' => now(), 'cancel_reason' => 'سبب تجريبي']);
    $booking->refresh();

    // the booking and the people and places around it
    expect($booking->branch)->toBeInstanceOf(Branch::class)
        ->and($booking->customer->bookings->pluck('id')->all())->toBe([$booking->id])
        ->and($booking->creator->createdBookings->pluck('id')->all())->toBe([$booking->id])
        ->and($booking->responsible->followedBookings->pluck('id')->all())->toBe([$booking->id])
        ->and($booking->canceller->id)->toBe($booking->created_by)
        ->and($booking->branch->bookings->pluck('id')->all())->toBe([$booking->id]);

    // lines
    expect($booking->items->pluck('id')->sort()->values()->all())->toBe([$line->id, $package->id, $inside->id])
        ->and($line->booking->id)->toBe($booking->id)
        ->and($package->children->pluck('id')->all())->toBe([$inside->id])
        ->and($inside->parent->id)->toBe($package->id)
        ->and($line->fresh()->payable->id)->toBe($supplierCost->id)
        ->and($supplierCost->bookingItem->id)->toBe($line->id);

    // payments and their revenue entries
    expect($booking->payments->pluck('id')->all())->toBe([$payment->id])
        ->and($payment->booking->id)->toBe($booking->id)
        ->and($payment->branch->id)->toBe($booking->branch_id)
        ->and($payment->receiver)->toBeInstanceOf(User::class)
        ->and($payment->transaction->payment->id)->toBe($payment->id)
        ->and($payment->transaction->booking->id)->toBe($booking->id)
        ->and($payment->transaction->creator->id)->toBe($payment->received_by)
        ->and($booking->branch->payments->pluck('id')->all())->toBe([$payment->id])
        ->and($booking->transactions->pluck('id')->sort()->values()->all())->toBe([$payment->transaction_id, $payout->id])
        ->and($booking->branch->transactions)->toHaveCount(2);

    // team and payables
    expect($booking->assignments->pluck('id')->all())->toBe([$team->id])
        ->and($team->booking->id)->toBe($booking->id)
        ->and($team->user->assignments->pluck('id')->all())->toBe([$team->id])
        ->and($team->payable->assignment->id)->toBe($team->id)
        ->and($team->user->payables->pluck('id')->all())->toBe([$team->payable_id])
        ->and($team->payable->user->id)->toBe($team->user_id)
        ->and($booking->payables->pluck('id')->sort()->values()->all())->toBe(collect([$supplierCost->id, $team->payable_id])->sort()->values()->all())
        ->and($team->payable->booking->id)->toBe($booking->id)
        ->and($team->payable->transactions->pluck('id')->all())->toBe([$payout->id])
        ->and($payout->payable->id)->toBe($team->payable_id)
        ->and($payout->branch->id)->toBe($booking->branch_id);
});

it('FOUNDATION AC-4 money columns are whole fils in BIGINT and read and write as integers', function () {
    $money = [
        'bookings' => ['final_price_fils', 'fines_fils', 'paid_fils', 'remaining_fils'],   // paid and remaining: US-049; fines: US-039
        'booking_items' => ['unit_price_fils', 'total_fils', 'cost_fils'],
        'booking_payments' => ['amount_fils'],
        'transactions' => ['amount_fils'],
        'payables' => ['amount_fils', 'paid_fils'],
        'booking_assignments' => ['amount_fils'],
    ];
    foreach ($money as $table => $columns) {
        $found = collect(Schema::getColumns($table))->filter(fn (array $c) => str_ends_with($c['name'], '_fils'));
        expect($found->pluck('name')->sort()->values()->all())->toBe(collect($columns)->sort()->values()->all());
        foreach ($found as $column) {
            expect($column['type_name'])->toBe('bigint');
        }
    }

    $booking = Booking::factory()->create(['final_price_fils' => '1500.5']);
    $line = BookingItem::factory()->externalItem()->create(['unit_price_fils' => 12_345, 'qty' => 2, 'cost_fils' => '7.25']);
    $payment = BookingPayment::factory()->create(['amount_fils' => 100_001]);
    $payable = Payable::factory()->create(['amount_fils' => 40_000, 'paid_fils' => '12.5']);
    $team = BookingAssignment::factory()->create(['amount_fils' => 25_000]);

    $read = [
        [$booking->fresh()->final_price_fils, 1_500_500],
        [$line->fresh()->unit_price_fils, 12_345],
        [$line->fresh()->total_fils, 24_690],
        [$line->fresh()->cost_fils, 7_250],
        [$payment->fresh()->amount_fils, 100_001],
        [$payment->transaction->amount_fils, 100_001],
        [$payable->fresh()->paid_fils, 12_500],
        [$team->fresh()->amount_fils, 25_000],
    ];
    foreach ($read as [$got, $want]) {
        expect($got)->toBeInt()->toBe($want);
    }

    expect(fn () => Booking::factory()->create(['final_price_fils' => 10.5]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Payable::factory()->create(['amount_fils' => 0.1]))->toThrow(InvalidArgumentException::class);
});

it('FOUNDATION AC-5 a booking number is unique, also against soft-deleted drafts', function () {
    $draft = Booking::factory()->draft()->create(['number' => 'DB-2026-0001']);
    expect(fn () => Booking::factory()->create(['number' => 'DB-2026-0001']))->toThrow(UniqueConstraintViolationException::class);

    $draft->delete();
    expect(Booking::withTrashed()->find($draft->id)->number)->toBe('DB-2026-0001')
        ->and(fn () => Booking::factory()->create(['number' => 'DB-2026-0001']))->toThrow(UniqueConstraintViolationException::class);

    DB::table('booking_number_counters')->insert(['year' => 2026, 'last_number' => 1]);
    expect(fn () => DB::table('booking_number_counters')->insert(['year' => 2026, 'last_number' => 2]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('FOUNDATION AC-5 a customer phone is unique, and free again once that customer is in the trash', function () {
    $first = Customer::factory()->create(['phone' => '962791234567']);
    expect(fn () => Customer::factory()->create(['phone' => '962791234567']))->toThrow(UniqueConstraintViolationException::class);

    Customer::factory()->withoutPhone()->count(2)->create();
    expect(Customer::whereNull('phone')->count())->toBe(2);

    $first->delete();
    expect(Customer::factory()->create(['phone' => '962791234567'])->exists)->toBeTrue()
        ->and(Customer::withTrashed()->where('phone', '962791234567')->count())->toBe(2);
});

it('FOUNDATION AC-6 soft delete and version work on every editable model', function () {
    $editable = [
        'customer' => [Customer::factory()->create(), ['notes' => 'ملاحظة']],
        'booking' => [Booking::factory()->create(), ['venue' => 'قاعة أخرى']],
        'line' => [BookingItem::factory()->create(), ['qty' => 3]],
        'transaction' => [Transaction::factory()->create(), ['description' => 'بيان']],
        'payable' => [Payable::factory()->create(), ['paid_fils' => 1_000]],
        'team' => [BookingAssignment::factory()->create(), ['group_no' => 2]],
    ];

    /** @var Model $model */
    foreach ($editable as $name => [$model, $change]) {
        expect($model->fresh()->version)->toBe(1, "{$name} starts at version 1");
        $model->update($change);
        expect($model->fresh()->version)->toBe(2, "{$name} goes to version 2 on save");

        $model->delete();
        expect($model::find($model->id))->toBeNull()
            ->and($model::withTrashed()->find($model->id)->trashed())->toBeTrue();
        $model->restore();
        expect($model::find($model->id))->not->toBeNull();
    }

    // a customer payment is never edited or deleted: it is cancelled through its revenue entry (A-104)
    expect(Schema::hasColumns('booking_payments', ['version', 'deleted_at', 'updated_at']))->toBeFalse()
        ->and(Schema::hasColumn('booking_payments', 'version'))->toBeFalse()
        ->and(Schema::hasColumn('booking_payments', 'deleted_at'))->toBeFalse();
});

it('FOUNDATION enums hold the FSD values only', function () {
    expect(array_column(BookingType::cases(), 'value'))->toBe(['event', 'rental', 'henna', 'sale'])
        ->and(array_column(BookingStatus::cases(), 'value'))->toBe(Booking::OPEN + [5 => 'completed', 6 => 'cancelled'])
        ->and(array_keys(trans('statuses.booking')))->toBe(array_column(BookingStatus::cases(), 'value'))
        ->and(array_keys(trans('statuses.revenue')))->toBe(array_column(TransactionStatus::cases(), 'value'))
        ->and(array_keys(trans('statuses.payable')))->toBe(array_column(PayableStatus::cases(), 'value'))
        ->and(array_column(LineType::cases(), 'value'))->toBe(['package', 'service', 'kosha', 'inventory_item', 'product', 'external_item', 'other_request'])
        ->and(array_column(PaymentKind::cases(), 'value'))->toBe(['deposit', 'payment', 'completion', 'fine', 'henna', 'sale', 'opening', 'security'])
        ->and(array_column(PaymentMethod::cases(), 'value'))->toBe(['cash', 'cliq', 'bank', 'customer_credit', 'loyalty_points', 'from_security', 'opening'])   // opening: US-015-b (A-91)
        ->and(array_column(PayableType::cases(), 'value'))->toBe(['freelancer', 'user_assignment', 'external_payment', 'external_stock', 'purchase', 'standalone', 'security_refund'])
        ->and(array_column(PersonType::cases(), 'value'))->toBe(['freelancer', 'user']);
});
