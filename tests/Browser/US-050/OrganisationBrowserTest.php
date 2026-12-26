<?php

/*
 * US-050 AC-2 in a browser: with «المطلوب» selected, tapping «إدراج» next to «سارة» puts her name into that field, without
 * typing. With no field touched, the name goes to the last value field. The taps are made by the test; a real finger on
 * a phone is manual QA.
 */

use App\Enums\AutoFill;
use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\OrganizationCategory;
use App\Models\User;
use App\Support\Organisation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));

    $branch = Branch::firstOrCreate(['name' => 'فرع السوق'], ['sort' => 1]);
    $this->actingAs(User::factory()->role(Role::AD)->create(['branch_id' => $branch->id, 'is_active' => true]));

    $venue = OrganizationCategory::create(['name' => 'المكان', 'auto_fill' => AutoFill::Venue, 'sort' => 1, 'is_active' => true]);
    $this->venueId = $venue->id;
    $this->needs = OrganizationCategory::create(['name' => 'المطلوب', 'auto_fill' => null, 'sort' => 2, 'is_active' => true]);

    $start = CarbonImmutable::parse('2026-12-26 19:00', 'Asia/Amman');
    $this->booking = Booking::factory()->create([
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed, 'branch_id' => $branch->id,
        'venue' => 'قاعة النخيل', 'starts_at' => $start, 'ends_at' => $start->addHours(4),
        'event_date' => $start->toDateString(), 'final_price_fils' => 10_000_000, 'paid_fils' => 0,
    ]);

    $sara = Freelancer::factory()->create(['name' => 'سارة الفرقة']);
    $role = FreelancerRole::create(['name' => 'طبالة', 'sort' => 1, 'is_active' => true]);
    BookingAssignment::create([
        'booking_id' => $this->booking->id, 'person_type' => PersonType::Freelancer, 'freelancer_id' => $sara->id,
        'role_id' => $role->id, 'amount_fils' => 0,
    ]);

    Organisation::save($this->booking, null, [
        ['category_id' => $venue->id, 'value' => 'قاعة النخيل'],
        ['category_id' => $this->needs->id, 'value' => 'ورد'],
    ], 0, auth()->user());
});

it('US-050 AC-2 «إدراج» puts the name into the field the user touched last, without typing', function () {
    $venue = '[data-category="'.$this->venueId.'"] [data-org-value]';
    $needs = '[data-category="'.$this->needs->id.'"] [data-org-value]';

    visit(route('org01', $this->booking->id, absolute: false))->resize(360, 740)
        ->click($venue)
        ->click('[data-insert]')
        ->assertScript("document.querySelector('{$venue}').value.includes('سارة الفرقة')", true)
        ->assertScript("document.querySelector('{$needs}').value === 'ورد'", true);
});

it('US-050 AC-2 with no field selected, «إدراج» uses the last value field', function () {
    $field = '[data-category="'.$this->needs->id.'"] [data-org-value]';

    visit(route('org01', $this->booking->id, absolute: false))->resize(360, 740)
        ->click('[data-insert]')
        ->assertScript("document.querySelector('{$field}').value.includes('سارة الفرقة')", true);
});
