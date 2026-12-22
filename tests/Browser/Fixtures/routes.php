<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Tests\Browser\Fixtures\DemoFields;
use Tests\Browser\Fixtures\DemoForm;
use Tests\Browser\Fixtures\DemoList;
use Tests\Browser\Fixtures\DemoPhotos;
use Tests\Browser\Fixtures\DemoPrint;
use Tests\Browser\Fixtures\DemoRecord;

/**
 * Test-only pages for the shared components. They are registered inside the tests,
 * never in routes/web.php, so the real app gains no screen from them.
 */
function registerDemoPages(): void
{
    // Livewire posts back to the server, so the session must survive between requests.
    config(['session.driver' => 'file']);

    View::addNamespace('fixtures', __DIR__.'/views');
    Livewire::component('demo-form', DemoForm::class);
    Livewire::component('demo-fields', DemoFields::class);
    Livewire::component('demo-photos', DemoPhotos::class);
    Livewire::component('demo-list', DemoList::class);
    Livewire::component('demo-print', DemoPrint::class);
    Livewire::component('demo-record', DemoRecord::class);

    Route::middleware('web')->group(function () {
        Route::get('/_demo/components', fn () => view('fixtures::components'));
        Route::get('/_demo/fields', fn () => view('fixtures::fields'));
        Route::get('/_demo/photos', fn () => view('fixtures::photos'));
        Route::get('/_demo/list', fn () => view('fixtures::list'));
        Route::get('/_demo/print', fn () => view('fixtures::print'));
        Route::get('/_demo/history/{user}', fn (User $user) => view('fixtures::history', ['record' => $user]))->middleware('auth');
        Route::get('/_demo/other', fn () => view('fixtures::components'));
        Route::get('/_demo/shell-form', fn () => view('fixtures::shell-form'))->middleware('auth');
        Route::get('/_demo/record/{user}', fn (User $user) => view('fixtures::record', ['record' => $user]))->middleware('auth');
    });
}
