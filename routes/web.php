<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', ['pesan' => 'M0 berhasil: Laravel + Inertia + Vue + Tailwind jalan']);
});