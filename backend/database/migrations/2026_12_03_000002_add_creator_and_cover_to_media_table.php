<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan pemilik konten (creator) dan path cover media.
     */
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->foreignId('creator_id')
                ->nullable()
                ->after('type')
                ->constrained('users')
                ->nullOnDelete();

            $table->string('cover_path')
                ->nullable()
                ->after('metadata');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropConstrainedForeignId('creator_id');
            $table->dropColumn('cover_path');
        });
    }
};
