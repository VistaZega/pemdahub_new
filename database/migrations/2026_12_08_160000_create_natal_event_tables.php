<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('natal_checkins')) {
            Schema::create('natal_checkins', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('event_year')->default(2026)->index();
                $table->string('checkin_type', 20)->default('mandiri')->index(); // mandiri | grup
                $table->string('participant_type', 20)->default('siswa')->index(); // siswa | guru
                $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->string('raw_photo_path')->nullable();
                $table->string('rendered_photo_path')->nullable();
                $table->string('frame_style', 50)->default('royal_christmas');
                $table->string('filter_style', 50)->default('original');
                $table->string('pose_tag', 80)->nullable();
                $table->json('editor_config')->nullable();
                $table->text('greeting_message');
                $table->unsignedInteger('likes_count')->default(0)->index();
                $table->boolean('is_nominated')->default(false)->index();
                $table->string('winner_category', 50)->nullable()->index(); // ucapan_terbaik | foto_mandiri_terbaik | foto_grup_terbaik
                $table->timestamp('checked_in_at')->useCurrent();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('natal_checkin_members')) {
            Schema::create('natal_checkin_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('natal_checkin_id')->constrained('natal_checkins')->cascadeOnDelete();
                $table->unsignedSmallInteger('event_year')->default(2026)->index();
                $table->string('member_type', 20)->index(); // student | employee
                $table->unsignedBigInteger('student_id')->nullable()->index();
                $table->unsignedBigInteger('employee_id')->nullable()->index();
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedBigInteger('classroom_id')->nullable()->index();
                $table->string('member_name', 150);
                $table->string('member_label', 150)->nullable(); // e.g., "XI TKJ 1 • SMKS Pembda" or "Guru • SMAS Pembda 1"
                $table->timestamps();

                $table->index(['event_year', 'member_type', 'student_id'], 'natal_member_student_idx');
                $table->index(['event_year', 'member_type', 'employee_id'], 'natal_member_employee_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('natal_checkin_members');
        Schema::dropIfExists('natal_checkins');
    }
};
