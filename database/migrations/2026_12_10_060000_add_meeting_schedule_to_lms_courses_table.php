<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom jadwal PembdaTEMU ke tabel lms_courses.
     */
    public function up(): void
    {
        if (!Schema::hasTable('lms_courses')) {
            return;
        }

        Schema::table('lms_courses', function (Blueprint $table) {
            if (!Schema::hasColumn('lms_courses', 'meeting_scheduled_at')) {
                $table->timestamp('meeting_scheduled_at')->nullable()->after('meeting_started_at');
            }
            if (!Schema::hasColumn('lms_courses', 'meeting_schedule_note')) {
                $table->string('meeting_schedule_note', 255)->nullable()->after('meeting_scheduled_at');
            }
        });
    }

    /**
     * Hapus kolom jadwal PembdaTEMU jika rollback.
     */
    public function down(): void
    {
        if (!Schema::hasTable('lms_courses')) {
            return;
        }

        Schema::table('lms_courses', function (Blueprint $table) {
            $drops = [];
            if (Schema::hasColumn('lms_courses', 'meeting_scheduled_at')) {
                $drops[] = 'meeting_scheduled_at';
            }
            if (Schema::hasColumn('lms_courses', 'meeting_schedule_note')) {
                $drops[] = 'meeting_schedule_note';
            }
            if (!empty($drops)) {
                $table->dropColumn($drops);
            }
        });
    }
};
