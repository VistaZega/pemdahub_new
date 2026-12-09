<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom video pada tabel news untuk mendukung unggahan/tautan MP4.
     */
    public function up(): void
    {
        if (!Schema::hasTable('news') || Schema::hasColumn('news', 'video')) {
            return;
        }

        Schema::table('news', function (Blueprint $table) {
            $table->string('video', 500)->nullable()->after('image');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('news') || !Schema::hasColumn('news', 'video')) {
            return;
        }

        Schema::table('news', function (Blueprint $table) {
            $table->dropColumn('video');
        });
    }
};
