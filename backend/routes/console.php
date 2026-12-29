<?php

use App\Models\JwtRevocation;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Bersihkan catatan token yang sudah kedaluwarsa agar tabel tidak membengkak.
Schedule::call(fn () => JwtRevocation::query()->where('expires_at', '<', now())->delete())
    ->daily()
    ->description('Bersihkan token JWT yang sudah kedaluwarsa');
