<?php

/*
 * US-065 AC-4 in a browser, at phone width 360 px: ticking two pending entries and «تأكيد المحدد» then C-404 «تأكيد»
 * confirms both. The table (computer) and the cards (phone) each have a tick box per row, bound to the same list.
 */

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Transaction;
use App\Models\User;
use App\Support\PaymentRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
});

it('US-065 AC-4 on a phone: two ticked entries, «تأكيد المحدد», C-404, both confirmed', function () {
    $em = User::factory()->role(Role::EM)->create();
    $this->actingAs($em);
    $branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    foreach ([100_000, 50_000] as $amount) {
        $b = Booking::factory()->create(['final_price_fils' => 650_000, 'branch_id' => $branch->id, 'event_type_id' => EventType::factory()->create()->id]);
        PaymentRecorder::record($b->id, ['amount' => $amount, 'method' => PaymentMethod::Cash, 'branch_id' => $branch->id,
            'paid_at' => CarbonImmutable::now('Asia/Amman'), 'received_by' => $em->id, 'reference_no' => null, 'note' => null], $em);
    }
    [$a, $b] = Transaction::orderBy('id')->pluck('id')->all();

    $page = visit('/finance/income')->resize(360, 740);
    $page->click(".only-mob [data-card=\"{$a}\"] input[type=checkbox]")
        ->assertSee('تأكيد المحدد (1)')
        ->click(".only-mob [data-card=\"{$b}\"] input[type=checkbox]")
        ->assertSee('تأكيد المحدد (2)')
        ->click('[data-bulk]')
        ->assertSee(msg('C-404', ['العدد' => 2, 'المبلغ' => '150']))
        ->click('[data-confirm="C-404"] [data-ok]')
        ->assertSee(msg('S-407', ['العدد' => 2]));

    expect(Transaction::where('status', TransactionStatus::Confirmed->value)->count())->toBe(2);
});

it('US-065 AC-2 on a phone: «⋮» «إلغاء», C-403 needs a reason, then the entry is «ملغى»', function () {
    $em = User::factory()->role(Role::EM)->create();
    $this->actingAs($em);
    $branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $b = Booking::factory()->create(['final_price_fils' => 650_000, 'branch_id' => $branch->id, 'event_type_id' => EventType::factory()->create()->id]);
    PaymentRecorder::record($b->id, ['amount' => 100_000, 'method' => PaymentMethod::Cash, 'branch_id' => $branch->id,
        'paid_at' => CarbonImmutable::now('Asia/Amman'), 'received_by' => $em->id, 'reference_no' => null, 'note' => null], $em);
    $id = Transaction::value('id');

    $page = visit('/finance/income')->resize(360, 740);
    $page->click(".only-mob [data-card=\"{$id}\"] [data-kebab]")
        ->click(".only-mob [data-card=\"{$id}\"] [data-cancel-tx]")
        ->assertSee(msg('C-403', ['المبلغ' => '100']))
        ->assertAttribute('[data-confirm="C-403"] [data-ok]', 'disabled', '')
        ->type('#cf-reason', 'دفعة مكررة')
        ->click('[data-confirm="C-403"] [data-ok]')
        ->assertSee(msg('S-403'));

    expect(Transaction::find($id)->status)->toBe(TransactionStatus::Cancelled)
        ->and(Transaction::find($id)->cancel_reason)->toBe('دفعة مكررة');
});
