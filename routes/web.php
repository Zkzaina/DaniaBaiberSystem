<?php

use App\Http\Controllers\MediaController;
use App\Livewire\Auth\SignInPage;
use Illuminate\Support\Facades\Route;

// The address of the system: the role's home page, or AUTH-01 without a session
Route::get('/', fn () => redirect()->route(auth()->user()->homeRoute()))->middleware('auth');

// AUTH-01 · تسجيل الدخول (US-001)
Route::get('/login', SignInPage::class)->middleware('guest')->name('login');

// Screens of later stories: «قيد البناء» (team decision, 22-12-2026)
$soon = fn (string $title) => fn () => view('placeholder', ['title' => $title]);

Route::get('/password/forgot', $soon('نسيت كلمة المرور'))->middleware('guest')->name('auth02');  // US-002
Route::middleware('auth')->group(function () use ($soon) {
    Route::get('/password/new', $soon('تعيين كلمة مرور جديدة'))->name('auth03');                 // US-004
    Route::get('/dashboard', $soon('لوحة التحكم'))->middleware('role:admin,sa')->name('dsh01');
    Route::get('/today', $soon('يومي'))->middleware('role:employee')->name('dsh02');
    Route::get('/warehouse', $soon('مهامي'))->middleware('role:warehouse')->name('wh01');
});

// Photos of the internal system open only with a valid session (FSD §7.2).
Route::get('/media/{media}', MediaController::class)->middleware('auth')->name('media.show');
