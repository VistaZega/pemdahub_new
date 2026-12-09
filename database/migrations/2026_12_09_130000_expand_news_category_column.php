<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah kolom category pada tabel news dari ENUM menjadi VARCHAR(50)
     * agar mendukung kategori 'motivasi' dan kategori baru di masa depan.
     */
    public function up(): void
    {
        if (!Schema::hasTable('news') || !Schema::hasColumn('news', 'category')) {
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `news` MODIFY COLUMN `category` VARCHAR(50) NOT NULL DEFAULT 'kegiatan'");
        } else {
            Schema::table('news', function (Blueprint $table) {
                $table->string('category', 50)->default('kegiatan')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('news') || !Schema::hasColumn('news', 'category')) {
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            // Kembalikan ke ENUM hanya jika tidak ada nilai di luar daftar awal
            $hasCustomCategory = DB::table('news')
                ->whereNotIn('category', ['prestasi', 'kegiatan', 'kerjasama', 'pengumuman'])
                ->exists();

            if (!$hasCustomCategory) {
                DB::statement("ALTER TABLE `news` MODIFY COLUMN `category` ENUM('prestasi', 'kegiatan', 'kerjasama', 'pengumuman') NOT NULL DEFAULT 'kegiatan'");
            }
        }
    }
};
