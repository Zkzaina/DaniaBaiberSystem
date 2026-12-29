<?php

/*
 * QA, 29-12-2026 · two users at the same moment. Two real PHP processes spent the same credit and the same points twice,
 * refunded a deposit twice, lost loyalty points and stopped each other on the counters. One test process cannot race with
 * itself, so these tests keep the rules that ended it: what a transaction reads after a wait, and the order of the locks.
 */

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use App\Support\BookingCancellation;
use App\Support\HennaShare;
use App\Support\Imports\CustomersImport;
use App\Support\Imports\ImportFile;
use App\Support\Lists\Column;
use App\Support\PaymentRecorder;
use App\Support\RevenueEntries;
use App\Support\Xlsx;
use App\Support\YearCounter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    FakeWhatsApp::install();
    $this->branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->user = User::factory()->role(Role::AD)->create(['branch_id' => $this->branch->id]);
    $this->actingAs($this->user);
});

function smBooking(array $attrs = []): Booking
{
    return Booking::factory()->event()->create(['status' => BookingStatus::Confirmed, 'branch_id' => test()->branch->id,
        'customer_id' => Customer::factory()->create()->id, 'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00',
        'ends_at' => '2027-06-20 23:00', 'final_price_fils' => 100_000, 'created_by' => test()->user->id,
        'responsible_user_id' => test()->user->id, ...$attrs]);
}

function smPay(Booking $b, int $fils = 100_000): array
{
    return PaymentRecorder::record($b->id, ['amount' => $fils, 'method' => PaymentMethod::Cash, 'branch_id' => test()->branch->id,
        'paid_at' => CarbonImmutable::now('Asia/Amman'), 'received_by' => test()->user->id, 'reference_no' => null, 'note' => null], test()->user);
}

/** The tables locked with FOR UPDATE while $do runs, in order. */
function smLocks(Closure $do): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $do();
    DB::disableQueryLog();

    return collect(DB::getQueryLog())->pluck('query')->filter(fn ($q) => str_ends_with($q, 'for update'))
        ->map(fn ($q) => preg_match('/from `(\w+)`/', $q, $m) ? $m[1] : '')->values()->all();
}

it('QA a transaction that waited for a lock reads the figures as they are now', function () {
    expect(DB::selectOne('select @@session.transaction_isolation as level')->level)->toBe('READ-COMMITTED');
});

it('QA a payment is refused on a booking cancelled while its window was open', function () {
    $b = smBooking();
    BookingCancellation::cancel($b, (int) $b->fresh()->version, 'اعتذرت', $this->user);

    expect(fn () => smPay($b))->toThrow(ValidationException::class, msg('E-904'))
        ->and($b->payments()->count())->toBe(0);
});

it('QA confirming or cancelling an entry locks its booking first, as a payment and a cancellation do', function () {
    $entry = smPay(smBooking(), 40_000)[0]->transaction_id;

    expect(array_slice(smLocks(fn () => RevenueEntries::confirm($entry, $this->user)), 0, 2))->toBe(['bookings', 'transactions'])
        ->and(array_slice(smLocks(fn () => RevenueEntries::cancel($entry, 'خطأ', $this->user)), 0, 2))->toBe(['bookings', 'transactions']);
});

it('QA the henna share of a staff member is counted by one save at a time', function () {
    expect(smLocks(fn () => HennaShare::refresh($this->user->id, '2026-12-29'))[0])->toBe('users');
});

it('QA the counters lock their row with the update itself, and a new year starts at 1', function () {
    foreach (['booking_number_counters', 'transaction_number_counters', 'purchase_number_counters'] as $table) {
        expect(YearCounter::next($table, 2031))->toBe(1)->and(YearCounter::next($table, 2031))->toBe(2);
        DB::flushQueryLog();
        DB::enableQueryLog();
        YearCounter::next($table, 2031);
        DB::disableQueryLog();
        expect(DB::getQueryLog()[0]['query'])->toStartWith('update')
            ->and(collect(DB::getQueryLog())->contains(fn ($q) => str_starts_with($q['query'], 'insert')))->toBeFalse();
    }
});

it('QA a name that starts with «=» is a text in the Excel files, never a formula', function () {
    $path = tempnam(sys_get_temp_dir(), 'sm');
    $xml = function () use ($path) {
        $zip = new ZipArchive;
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        return $sheet;
    };

    Xlsx::write($path, 'العملاء', [Column::make('name', 'الاسم')], [['name' => '=1+1']]);
    expect($xml())->not->toContain('<f>');
    Xlsx::writeSheets($path, [['name' => 'س', 'header' => ['أ'], 'rows' => [['=1+1']], 'money' => []]]);
    expect($xml())->not->toContain('<f>');
    ImportFile::errors(new CustomersImport, [['row' => 2, 'values' => ['=1+1'], 'errors' => [[1, 'x']]]], $path);
    expect($xml())->not->toContain('<f>')->and(ImportFile::read($path, 5)[2][0])->toBe('=1+1');
    unlink($path);
});

it('QA backups:open turns an encrypted backup back into SQL, and refuses a damaged file', function () {
    [$file, $to] = [tempnam(sys_get_temp_dir(), 'enc'), sys_get_temp_dir().'/sm-'.uniqid().'.sql'];
    file_put_contents($file, Crypt::encryptString('INSERT INTO t VALUES (\'ليلى\');'));
    $this->artisan('backups:open', ['file' => $file, 'to' => $to])->assertSuccessful();
    expect(file_get_contents($to))->toBe('INSERT INTO t VALUES (\'ليلى\');');
    $this->artisan('backups:open', ['file' => $file, 'to' => $to])->assertFailed();   // never over another file
    unlink($to);

    file_put_contents($file, 'broken');
    $this->artisan('backups:open', ['file' => $file, 'to' => $to])->assertFailed();
    expect(file_exists($to))->toBeFalse();
    unlink($file);
});
