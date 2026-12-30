<?php

use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\LineEditor;
use App\Livewire\Bookings\TeamAssignment;
use App\Livewire\Bookings\TransportWindow;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Freelancer;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Digits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
 * QA, 29-12-2026: a window left open while the booking was cancelled or completed on another device, and quantities typed
 * with Arabic digits or far too large.
 */

uses(RefreshDatabase::class);

function qa3Team(string $status = 'confirmed'): array
{
    $user = User::factory()->create(['role' => Role::AD]);
    $booking = Booking::factory()->create(['status' => $status, 'type' => 'event']);

    return [$user, $booking, Freelancer::factory()->create()];
}

function qa3Window(User $user, Booking $booking, Freelancer $person, array $with = [])
{
    return Livewire::actingAs($user)->test(TeamAssignment::class, ['bookingId' => $booking->id, ...$with])
        ->set('kind', 'freelancer')->set('personId', $person->id)->set('role', 'مصورة')->set('amount', '25');
}

it('adds nobody to a booking cancelled or completed while the window was open', function (string $status) {
    [$user, $booking, $person] = qa3Team();
    $window = qa3Window($user, $booking, $person);
    DB::table('bookings')->where('id', $booking->id)->update(['status' => $status]);

    $window->call('save')->assertDispatched('team-closed')->assertDispatched('dania-toast', text: msg('E-118'));

    expect(BookingAssignment::count())->toBe(0)->and(Payable::count())->toBe(0);
})->with(['cancelled', 'completed']);

it('keeps the team and the transport of a cancelled booking as they were', function () {
    [$user, $booking, $person] = qa3Team();
    qa3Window($user, $booking, $person)->call('save');
    $row = BookingAssignment::sole();
    $page = Livewire::actingAs($user)->test(BookingPage::class, ['booking' => $booking->id]);
    $edit = Livewire::actingAs($user)->test(TeamAssignment::class, ['bookingId' => $booking->id, 'assignmentId' => $row->id]);
    $transport = Livewire::actingAs($user)->test(TransportWindow::class, ['bookingId' => $booking->id])->set('type', 'app');
    DB::table('bookings')->where('id', $booking->id)->update(['status' => 'cancelled']);

    foreach ([$page->call('removeRow', $row->id), $page->call('confirmAssignment', $row->id), $edit->call('remove'), $transport->call('save')] as $screen) {
        $screen->assertDispatched('dania-toast', text: msg('E-118'));
    }

    expect($row->fresh()->trashed())->toBeFalse()
        ->and($row->fresh()->confirmed_at)->toBeNull()
        ->and($booking->fresh()->transport_type?->value)->not->toBe('app');
});

it('does not add a person again when her row was removed on another device', function () {
    [$user, $booking, $person] = qa3Team();
    qa3Window($user, $booking, $person)->call('save');
    $edit = Livewire::actingAs($user)->test(TeamAssignment::class, ['bookingId' => $booking->id, 'assignmentId' => BookingAssignment::sole()->id])->set('amount', '30');
    BookingAssignment::sole()->delete();

    $edit->call('save')->assertDispatched('dania-toast', text: msg('E-905'));

    expect(BookingAssignment::count())->toBe(0);
});

it('reads a quantity in Arabic digits and refuses one that is too large', function () {
    expect(Digits::quantity('٢٥'))->toBe(25)
        ->and(Digits::quantity(' 007 '))->toBe(7)
        ->and(array_map(Digits::quantity(...), ['0', '', '-1', '1.5', '0790000001', '99999999999999999999', null]))->toBe(array_fill(0, 7, null));

    $editor = Livewire::actingAs(User::factory()->create(['role' => Role::EM]))
        ->test(LineEditor::class, ['kind' => 'external_item']);
    $editor->set('supplierId', (string) Supplier::factory()->create()->id)->set('qty', '99999999999')->set('extName', 'طاولات')->call('save')->assertHasErrors('qty');
    $editor->set('qty', '٥')->call('save')->assertHasNoErrors('qty');
});

it('opens the pages of a link with an impossible date', function (string $path) {
    $this->actingAs(User::factory()->create(['role' => Role::AD]))
        ->get($path.'?date=2026-13-45&from=2026-13-45&to=2026-02-31')->assertOk();
})->with(['/reports/summary', '/reports/day', '/reports/period', '/reports/revenue', '/organisation', '/finance/income', '/finance/payments']);
