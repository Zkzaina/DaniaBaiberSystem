<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\SignOutController;
use App\Livewire\Auth\SignInPage;
use App\Support\Navigation;
use Illuminate\Support\Facades\Route;

// The address of the system: the role's home page, or AUTH-01 without a session
Route::get('/', fn () => redirect()->route(auth()->user()->homeRoute()))->middleware('auth');

// AUTH-01 · تسجيل الدخول (US-001)
Route::get('/login', SignInPage::class)->middleware('guest')->name('login');

// «تسجيل الخروج» from the avatar menu and «المزيد» (US-088)
Route::post('/logout', SignOutController::class)->middleware('auth')->name('logout');

// Screens of later stories: «قيد البناء» (team decision, 22-12-2026)
$soon = fn (string $title, ?string $screen = null) => fn () => view('placeholder', ['title' => $title, 'screen' => $screen]);

Route::get('/password/forgot', $soon('نسيت كلمة المرور'))->middleware('guest')->name('auth02');  // US-002
Route::middleware('auth')->group(function () use ($soon) {
    Route::get('/password/new', $soon('تعيين كلمة مرور جديدة'))->name('auth03');                 // US-004

    // Every screen of the bar, the menu and the header (US-088). Only the roles whose menu has the screen
    // may open it (NFR-08). A story that builds a screen replaces its line here with the real page.
    foreach (Navigation::SCREENS as $id => [$title, $path]) {
        Route::get($path, $soon($title, $id))
            ->middleware('role:'.implode(',', Navigation::rolesFor($id)))
            ->name(Navigation::routeName($id));
    }
});

// Photos of the internal system open only with a valid session (FSD §7.2).
Route::get('/media/{media}', MediaController::class)->middleware('auth')->name('media.show');
