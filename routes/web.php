<?php

use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Photos of the internal system open only with a valid session (FSD §7.2).
Route::get('/media/{media}', MediaController::class)->middleware('auth')->name('media.show');
