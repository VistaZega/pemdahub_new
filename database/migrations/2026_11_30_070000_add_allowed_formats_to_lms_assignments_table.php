<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Format berkas yang diizinkan per tugas (dipilih guru).
     * NULL = perilaku lama (semua format yang didukung). Tidak ada data yang diubah/dihapus.
     */
    public function up(): void
    {
        if (Schema::hasTable('lms_assignments') && !Schema::hasColumn('lms_assignments', 'allowed_formats')) {
            Schema::table('lms_assignments', function (Blueprint $table) {
                $table->json('allowed_formats')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lms_assignments', 'allowed_formats')) {
            Schema::table('lms_assignments', function (Blueprint $table) {
                $table->dropColumn('allowed_formats');
            });
        }
    }
};
