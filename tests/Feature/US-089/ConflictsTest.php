<?php

/*
 * US-089 on the server: the record version (A-23, E-905) and the same request refused within
 * 10 seconds (§7.4). The connection bar, the inputs kept on the device and W-950 are in tests/Browser/US-089.
 */

use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use App\Support\Msg;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Browser\Fixtures\DemoRecord;

uses(RefreshDatabase::class);

beforeEach(fn () => registerDemoPages());

$toastIs = fn (string $code) => fn (string $event, array $params) => $params['text'] === msg($code);

/* ---------- AC-3 ---------- */

it('US-089 AC-3 a record changed by another user after it was opened: E-905, nothing saved, inputs kept', function () use ($toastIs) {
    $record = User::factory()->role(Role::EM)->create(['name' => 'سلمى']);
    $this->actingAs(User::factory()->role(Role::AD)->create());

    $form = Livewire::test(DemoRecord::class, ['user' => $record]);

    // someone else saves in between
    User::find($record->id)->update(['name' => 'سلمى أحمد']);

    $form->set('name', 'سلمى محمود')
        ->call('save')
        ->assertDispatched('dania-toast', $toastIs('E-905'))
        ->assertNotDispatched('dania-saved')
        ->assertSet('name', 'سلمى محمود');

    expect($record->fresh()->name)->toBe('سلمى أحمد')
        ->and($record->fresh()->version)->toBe(2);
});

it('US-089 AC-3 a record nobody else changed saves, and the next save from the same form works too', function () use ($toastIs) {
    $record = User::factory()->role(Role::EM)->create(['name' => 'سلمى']);
    $this->actingAs(User::factory()->role(Role::AD)->create());

    Livewire::test(DemoRecord::class, ['user' => $record])
        ->set('name', 'سلمى محمود')->call('save')
        ->assertDispatched('dania-toast', $toastIs('S-001'))
        ->assertDispatched('dania-saved')
        ->assertSet('version', 2)
        ->set('name', 'سلمى م.')->call('save')
        ->assertSet('version', 3);

    expect($record->fresh()->name)->toBe('سلمى م.');
});

it('US-089 AC-3 the version goes up by one with every saved change and stays out of the audit lines', function () {
    $branch = Branch::create(['name' => 'فرع السوق']);
    expect($branch->fresh()->version)->toBe(1);

    $branch->update(['name' => 'فرع السوق الرئيسي']);
    $branch->update(['name' => 'فرع السوق الرئيسي']); // no change: no new version
    expect($branch->fresh()->version)->toBe(2);

    $u = User::factory()->create(['name' => 'أ']);
    $u->update(['name' => 'ب']);
    expect(AuditLog::where('entity_id', $u->id)->where('action', 'update')->get()
        ->pluck('changes')->flatten(1)->pluck('field')->all())->not->toContain('version');
});

it('US-089 AC-3 saving on an older version is refused for any versioned record', function () {
    $branch = Branch::create(['name' => 'فرع المول']);
    $opened = $branch->version;
    Branch::find($branch->id)->update(['name' => 'فرع المول الجديد']);

    $branch->name = 'اسم آخر';
    expect(fn () => $branch->saveAtVersion($opened))->toThrow(VersionConflict::class);
    expect($branch->fresh()->name)->toBe('فرع المول الجديد');
});

it('US-089 AC-3 every editable table has its version column', function (string $table) {
    expect(Schema::hasColumn($table, 'version'))->toBeTrue();
})->with(['users', 'branches']);

it('US-089 AC-3 the form cannot change the version it sends back', function () {
    $record = User::factory()->create();
    $this->actingAs(User::factory()->role(Role::AD)->create());

    expect(fn () => Livewire::test(DemoRecord::class, ['user' => $record])->set('version', 99))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

/* ---------- AC-4 ---------- */

it('US-089 AC-4 the same confirmation sent again within 10 seconds is refused; after 10 seconds it is accepted', function () {
    $record = User::factory()->create();
    $this->actingAs(User::factory()->role(Role::AD)->create());
    $count = fn () => (int) Cache::get('demo-confirms:'.$record->id);

    Livewire::test(DemoRecord::class, ['user' => $record])->call('confirm');
    Livewire::test(DemoRecord::class, ['user' => $record])->call('confirm');
    expect($count())->toBe(1);

    $this->travel(9)->seconds();
    Livewire::test(DemoRecord::class, ['user' => $record])->call('confirm');
    expect($count())->toBe(1);

    $this->travel(2)->seconds();
    Livewire::test(DemoRecord::class, ['user' => $record])->call('confirm');
    expect($count())->toBe(2);
});

it('US-089 AC-4 a different user or a different record is not the same request', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $count = fn (User $r) => (int) Cache::get('demo-confirms:'.$r->id);

    $this->actingAs(User::factory()->role(Role::AD)->create());
    Livewire::test(DemoRecord::class, ['user' => $a])->call('confirm');
    Livewire::test(DemoRecord::class, ['user' => $b])->call('confirm');

    $this->actingAs(User::factory()->role(Role::EM)->create());
    Livewire::test(DemoRecord::class, ['user' => $a])->call('confirm');

    expect($count($a))->toBe(2)->and($count($b))->toBe(1);
});

/* ---------- W-950 text ---------- */

it('US-089 W-950 uses the FSD text and buttons', function () {
    expect(msg('W-950'))->toBe('لديك بيانات غير محفوظة من جلستك السابقة. هل تريد استرجاعها؟')
        ->and(Msg::buttons('W-950'))->toBe(['استرجاع', 'تجاهل']);
});
