<?php

/*
 * US-020 · CMP-10 «+ عميل جديد» on the booking forms: the button opens CUS-02 in its short mode, and that form has to be on
 * the page, or the click does nothing (found on dania_dev: the form was only embedded on the customers list).
 * Every booking form with a customer picker embeds the customer form beside it.
 */

use App\Enums\Role;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\HennaBookingForm;
use App\Livewire\Bookings\RentalBookingForm;
use App\Livewire\Bookings\SaleBookingForm;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->actingAs($this->em);
});

it('US-020 the event booking form embeds the customer form for «+ عميل جديد»', function () {
    Livewire::test(EventBookingForm::class)->assertSeeHtml('data-customer-form');
});

it('US-020 the henna booking form embeds the customer form for «+ عميل جديد»', function () {
    Livewire::test(HennaBookingForm::class)->assertSeeHtml('data-customer-form');
});

it('US-020 the rental booking form embeds the customer form for «+ عميل جديد»', function () {
    Livewire::test(RentalBookingForm::class)->assertSeeHtml('data-customer-form');
});

it('US-020 the sale booking form embeds the customer form for «+ عميل جديد»', function () {
    Livewire::test(SaleBookingForm::class)->assertSeeHtml('data-customer-form');
});
