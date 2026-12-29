<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Katalog media FlipPlay. Kolom `type` menyimpan jenis media
     * (anime/drama/manga/light_novel) dan `metadata` menyimpan atribut
     * khusus tiap jenis media dalam bentuk JSON.
     */
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->enum('type', ['anime', 'drama', 'manga', 'light_novel']);
            $table->string('genre');
            $table->unsignedSmallInteger('year');
            $table->text('synopsis');
            $table->boolean('is_premium')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['type', 'title']);
            $table->index('is_premium');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
