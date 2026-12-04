
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('additional_report_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id');
            $table->foreignId('semester_id');
            $table->string('status', 20)->default('draft');
            $table->foreignId('finalized_by')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->foreign('classroom_id', 'ar_p_class_fk')
                ->references('id')->on('classrooms')->restrictOnDelete();

            $table->foreign('semester_id', 'ar_p_sem_fk')
                ->references('id')->on('semesters')->restrictOnDelete();

            $table->foreign('finalized_by', 'ar_p_final_fk')
                ->references('id')->on('users')->nullOnDelete();

            $table->unique(['classroom_id', 'semester_id'], 'ar_p_class_sem_uq');
            $table->index(['status', 'semester_id'], 'ar_p_status_sem_idx');
        });

        Schema::create('additional_report_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('additional_report_period_id');
            $table->string('subject_name', 150);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable();
            $table->timestamps();

            $table->foreign('additional_report_period_id', 'ar_s_period_fk')
                ->references('id')->on('additional_report_periods')->restrictOnDelete();

            $table->foreign('created_by', 'ar_s_creator_fk')
                ->references('id')->on('users')->nullOnDelete();

            $table->unique(
                ['additional_report_period_id', 'subject_name'],
                'ar_s_period_name_uq'
            );

            $table->index(
                ['additional_report_period_id', 'is_active', 'display_order'],
                'ar_s_order_idx'
            );
        });

        Schema::create('additional_report_import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('additional_report_subject_id');
            $table->foreignId('uploaded_by')->nullable();
            $table->string('original_filename', 255);
            $table->string('file_sha256', 64)->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('invalid_rows')->default(0);
            $table->string('status', 20)->default('preview');
            $table->json('summary')->nullable();
            $table->timestamps();

            $table->foreign('additional_report_subject_id', 'ar_i_subject_fk')
                ->references('id')->on('additional_report_subjects')->restrictOnDelete();

            $table->foreign('uploaded_by', 'ar_i_uploader_fk')
                ->references('id')->on('users')->nullOnDelete();

            $table->index(
                ['additional_report_subject_id', 'created_at'],
                'ar_i_subject_date_idx'
            );
        });

        Schema::create('additional_report_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('additional_report_subject_id');
            $table->foreignId('student_id');
            $table->decimal('final_score', 5, 2)->nullable();
            $table->text('competency_description')->nullable();
            $table->foreignId('import_batch_id')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->foreignId('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('additional_report_subject_id', 'ar_sc_subject_fk')
                ->references('id')->on('additional_report_subjects')->restrictOnDelete();

            $table->foreign('student_id', 'ar_sc_student_fk')
                ->references('id')->on('students')->restrictOnDelete();

            $table->foreign('import_batch_id', 'ar_sc_import_fk')
                ->references('id')->on('additional_report_import_batches')->nullOnDelete();

            $table->foreign('created_by', 'ar_sc_creator_fk')
                ->references('id')->on('users')->nullOnDelete();

            $table->foreign('updated_by', 'ar_sc_updater_fk')
                ->references('id')->on('users')->nullOnDelete();

            $table->unique(
                ['additional_report_subject_id', 'student_id'],
                'ar_sc_subject_student_uq'
            );

            $table->index('student_id', 'ar_sc_student_idx');
        });

        Schema::create('additional_report_period_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('additional_report_period_id');
            $table->foreignId('user_id')->nullable();
            $table->string('action', 40);
            $table->text('reason')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();

            $table->foreign('additional_report_period_id', 'ar_l_period_fk')
                ->references('id')->on('additional_report_periods')->cascadeOnDelete();

            $table->foreign('user_id', 'ar_l_user_fk')
                ->references('id')->on('users')->nullOnDelete();

            $table->index(
                ['additional_report_period_id', 'created_at'],
                'ar_l_period_date_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('additional_report_period_logs');
        Schema::dropIfExists('additional_report_scores');
        Schema::dropIfExists('additional_report_import_batches');
        Schema::dropIfExists('additional_report_subjects');
        Schema::dropIfExists('additional_report_periods');
    }
};
