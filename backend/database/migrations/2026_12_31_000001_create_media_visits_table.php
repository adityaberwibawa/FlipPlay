<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat kunjungan media per pengguna. Unique index (user_id, media_id)
     * memastikan setiap media hanya muncul sekali; baris yang sudah ada
     * diperbarui last_visited_at-nya saat media dikunjungi kembali.
     */
    public function up(): void
    {
        Schema::create('media_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->timestamp('last_visited_at');
            $table->unique(['user_id', 'media_id']);
            $table->index(['user_id', 'last_visited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_visits');
    }
};
