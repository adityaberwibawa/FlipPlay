<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'application' => config('app.name').' API',
        'version' => '1.0.0',
        'status' => 'running',
        'documentation' => 'Lihat README.md pada repositori untuk daftar endpoint dan contoh request.',
        'api' => url('/api'),
        'health' => url('/up'),
    ]);
})->name('home');
