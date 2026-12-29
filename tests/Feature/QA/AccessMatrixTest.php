<?php

/*
 * QA · Access and data checks over every main screen (not a user story).
 *
 * 1. Role matrix: each screen answers each role the way its route rule says (EnsureRole): an allowed role never gets
 *    403, 404 or 500; a role the rule leaves out gets 403; a guest is sent to sign-in. Every problem is collected and
 *    reported together, so one run shows the whole list.
 * 2. The warehouse (BR-004) never sees a customer's name or a price on the screens it may open.
 * 3. Every tab of BKG-07 opens for the manager with a booking that has data.
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Package;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Service;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const QA_ALL = ['sa', 'admin', 'employee', 'warehouse'];
const QA_STAFF = ['sa', 'admin', 'employee'];
const QA_MANAGERS = ['sa', 'admin'];
const QA_SA = ['sa'];
const QA_SA_WH = ['sa', 'warehouse'];
const QA_SA_AD_WH = ['sa', 'admin', 'warehouse'];

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    Settings::forget();

    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);

    $this->users = [
        'sa' => User::factory()->role(Role::SA)->create(['name' => 'مدير النظام']),
        'admin' => User::factory()->role(Role::AD)->create(['name' => 'المديرة']),
        'employee' => User::factory()->role(Role::EM)->create(['name' => 'ريم']),
        'warehouse' => User::factory()->role(Role::WH)->create(['name' => 'المستودع']),
    ];

    $this->customer = Customer::factory()->create(['name' => 'ليلى الاختبار']);
    $this->eventType = EventType::factory()->create(['name' => 'عرس']);

    $this->booking = Booking::factory()->event()->create([
        'status' => BookingStatus::Confirmed,
        'branch_id' => $this->souq->id,
        'event_type_id' => $this->eventType->id,
        'customer_id' => $this->customer->id,
        'event_date' => '2027-06-20',
        'starts_at' => '2027-06-20 19:00',
        'ends_at' => '2027-06-20 23:00',
        'venue' => 'قاعة الياسمين',
        'final_price_fils' => 650_000,
        'created_by' => $this->users['employee']->id,
        'responsible_user_id' => $this->users['employee']->id,
    ]);
    $this->henna = Booking::factory()->henna()->create(['branch_id' => $this->souq->id, 'created_by' => $this->users['employee']->id, 'responsible_user_id' => $this->users['employee']->id]);
    $this->rental = Booking::factory()->rental()->create(['branch_id' => $this->souq->id, 'created_by' => $this->users['employee']->id, 'responsible_user_id' => $this->users['employee']->id]);
    $this->payment = BookingPayment::factory()->create([
        'booking_id' => $this->booking->id,
        'amount_fils' => 100_000,
    ]);

    $this->freelancer = Freelancer::factory()->create(['name' => 'هبة الاختبار']);
    $this->supplier = Supplier::factory()->create(['name' => 'مورد الاختبار']);
    $this->purchase = Purchase::factory()->create();
    $this->service = Service::factory()->create();
    $this->kosha = Kosha::factory()->create();
    $this->package = Package::factory()->create();
    $this->item = InventoryItem::factory()->create();
    $this->product = Product::factory()->create();
});

/**
 * Every screen the main menu and the booking screens open: route name, parameters, and the roles the route rule
 * allows (taken from routes/web.php, EnsureRole).
 *
 * @return array<string, array{0: array<string, mixed>, 1: list<string>}>
 */
function qaScreens(): array
{
    $b = fn () => test()->booking->id;

    return [
        'dsh01' => [[], QA_MANAGERS],
        'dsh02' => [[], QA_STAFF],
        'bkg01' => [[], QA_STAFF],
        'bkg02' => [[], QA_STAFF],
        'bkg03.new' => [[], QA_STAFF],
        'bkg04.new' => [[], QA_STAFF],
        'bkg05.new' => [[], QA_STAFF],
        'bkg06.new' => [[], QA_STAFF],
        'bkg07' => [['booking' => $b], QA_STAFF],
        'bkg03' => [['booking' => $b], QA_STAFF],
        'bkg04' => [['booking' => fn () => test()->henna->id], QA_STAFF],
        'bkg05' => [['booking' => fn () => test()->rental->id], QA_STAFF],
        'bkg09' => [['booking' => $b], QA_STAFF],
        'bkg10' => [['booking' => $b], QA_STAFF],
        'bkg11' => [['booking' => $b], QA_STAFF],
        'bkg12' => [['booking' => $b], QA_STAFF],
        'bkg13' => [['booking' => $b], QA_STAFF],
        'bkg14' => [['booking' => $b], QA_STAFF],
        'bkg15' => [['booking' => $b], QA_STAFF],
        'bkg16' => [['booking' => $b], QA_STAFF],
        'bkg17' => [['booking' => $b], QA_STAFF],
        'bkg.deliver' => [['booking' => $b], QA_STAFF],
        'bkg.collect' => [['booking' => $b], QA_STAFF],
        'bkg.delete' => [['booking' => $b], QA_STAFF],
        'doc01' => [['booking' => $b], QA_STAFF],
        'doc02' => [['payment' => fn () => test()->payment->id], QA_STAFF],
        'org01' => [['booking' => $b], QA_STAFF],
        'org02' => [[], QA_STAFF],
        'cal01' => [[], QA_ALL],
        'cat01' => [[], QA_STAFF],
        'cat02.new' => [[], QA_STAFF],
        'cat02' => [['service' => fn () => test()->service->id], QA_STAFF],
        'cat03' => [[], QA_STAFF],
        'cat04.new' => [[], QA_STAFF],
        'cat04' => [['kosha' => fn () => test()->kosha->id], QA_STAFF],
        'cat05' => [[], QA_STAFF],
        'cat06.new' => [[], QA_STAFF],
        'cat06' => [['package' => fn () => test()->package->id], QA_STAFF],
        'com01' => [[], QA_STAFF],
        'com02' => [['user' => fn () => test()->users['employee']->id], QA_STAFF],
        'cus01' => [[], QA_STAFF],
        'cus03' => [['customer' => fn () => test()->customer->id], QA_STAFF],
        'fin01' => [[], QA_STAFF],
        'fin02' => [[], QA_STAFF],
        'fin03' => [[], QA_STAFF],
        'fin04' => [[], QA_STAFF],
        'frl01' => [[], QA_STAFF],
        'frl03' => [['freelancer' => fn () => test()->freelancer->id], QA_STAFF],
        'inv01' => [[], QA_STAFF],
        'inv02.new' => [[], QA_STAFF],
        'inv02' => [['item' => fn () => test()->item->id], QA_STAFF],
        'inv03' => [[], QA_STAFF],
        'inv04.new' => [[], QA_STAFF],
        'inv04' => [['product' => fn () => test()->product->id], QA_STAFF],
        'inv05' => [[], QA_STAFF],
        'inv06' => [[], QA_STAFF],
        'msg01' => [[], QA_STAFF],
        'ntf01' => [[], QA_ALL],
        'rev01' => [[], QA_STAFF],
        'rpt01' => [[], QA_STAFF],
        'rpt02' => [[], QA_STAFF],
        'rpt03' => [[], QA_STAFF],
        'rpt04' => [[], QA_STAFF],
        'rpt05' => [[], QA_STAFF],
        'gen01' => [[], QA_STAFF],
        'sup01' => [[], QA_STAFF],
        'sup03' => [['supplier' => fn () => test()->supplier->id], QA_STAFF],
        'sup04' => [[], QA_STAFF],
        'sup05.new' => [[], QA_STAFF],
        'sup05' => [['purchase' => fn () => test()->purchase->id], QA_STAFF],
        'set01' => [[], QA_MANAGERS],
        'set03' => [[], QA_MANAGERS],
        'set04' => [[], QA_MANAGERS],
        'set05' => [[], QA_MANAGERS],
        'set06' => [[], QA_MANAGERS],
        'set07' => [[], QA_MANAGERS],
        'set08' => [[], QA_MANAGERS],
        'set09' => [[], QA_MANAGERS],
        'set10' => [[], QA_MANAGERS],
        'set12' => [[], QA_MANAGERS],
        'set11' => [[], QA_SA],
        'auth04' => [[], QA_ALL],
        'wh01' => [[], QA_SA_WH],
        'wh04' => [[], QA_SA_WH],
        'wh05' => [['purchase' => fn () => test()->purchase->id], QA_SA_WH],
        'wh06' => [[], QA_SA_AD_WH],
    ];
}

/** Resolves the parameters that are closures (they need the fixtures of this test). */
function qaResolve(array $params): array
{
    return array_map(fn ($v) => $v instanceof Closure ? $v() : $v, $params);
}

test('QA access matrix: every screen answers each role as its route rule says', function () {
    $problems = [];

    foreach (qaScreens() as $name => [$params, $allowed]) {
        $url = route($name, qaResolve($params));

        foreach ($this->users as $roleKey => $user) {
            try {
                $response = $this->actingAs($user)->get($url);
                $status = $response->getStatusCode();
            } catch (Throwable $e) {
                $problems[] = "{$name} · {$roleKey}: exception ".class_basename($e).' — '.mb_substr($e->getMessage(), 0, 160);

                continue;
            }

            if (in_array($roleKey, $allowed, true)) {
                if ($status >= 400) {
                    $problems[] = "{$name} · {$roleKey}: allowed, but got {$status}";
                } elseif ($status >= 300 && str_contains((string) $response->headers->get('Location'), 'login')) {
                    $problems[] = "{$name} · {$roleKey}: allowed, but sent to sign-in";
                }
            } elseif ($status !== 403) {
                $problems[] = "{$name} · {$roleKey}: must be refused (403), got {$status}";
            }
        }
    }

    expect($problems)->toBe([]);
});

test('QA guests are sent to sign-in on every screen that needs an account', function () {
    $problems = [];

    foreach (qaScreens() as $name => [$params]) {
        $response = $this->get(route($name, qaResolve($params)));
        $status = $response->getStatusCode();
        $location = (string) $response->headers->get('Location');

        if (! ($status === 302 && str_contains($location, 'login'))) {
            $problems[] = "{$name}: guest got {$status} ".($location !== '' ? "→ {$location}" : '');
        }
    }

    expect($problems)->toBe([]);
});

test('QA warehouse never sees a customer name or a price (BR-004)', function () {
    $wh = $this->users['warehouse'];
    $screens = ['wh01', 'wh04', 'wh06', 'cal01', 'ntf01'];
    $problems = [];

    foreach ($screens as $name) {
        $body = (string) $this->actingAs($wh)->get(route($name))->getContent();

        if (str_contains($body, 'ليلى الاختبار')) {
            $problems[] = "{$name}: shows the customer's name";
        }
        if (str_contains($body, '650 د.أ') || str_contains($body, '650.000')) {
            $problems[] = "{$name}: shows the booking's price";
        }
    }

    expect($problems)->toBe([]);
});

test('QA every tab of a booking opens for the manager with data', function () {
    $problems = [];

    foreach (['summary', 'lines', 'team', 'payments', 'security', 'warehouse', 'messages', 'log'] as $tab) {
        $response = $this->actingAs($this->users['sa'])
            ->get(route('bkg07', ['booking' => $this->booking->id, 'tab' => $tab]));

        if ($response->getStatusCode() >= 400) {
            $problems[] = "tab {$tab}: got {$response->getStatusCode()}";
        }
    }

    expect($problems)->toBe([]);
});

test('QA the delivery and collection windows open over the booking (BKG-07 #14 and #15)', function () {
    $em = $this->users['employee'];

    $deliver = $this->actingAs($em)->get(route('bkg.deliver', ['booking' => $this->rental->id]));
    $deliver->assertOk();
    expect((string) $deliver->getContent())->toContain('data-mode="deliver"');

    $this->rental->update(['status' => BookingStatus::Delivered]);
    $collect = $this->actingAs($em)->get(route('bkg.collect', ['booking' => $this->rental->id]));
    $collect->assertOk();
    expect((string) $collect->getContent())->toContain('data-mode="collect"');
});
