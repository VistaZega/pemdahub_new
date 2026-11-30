<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perluasan tabel final_projects untuk mendukung semua tingkat kelas SMK (X, XI, XII),
     * data detail ide produk kelompok, nomor registrasi unik, serta tabel riwayat analisis AI.
     */
    public function up(): void
    {
        Schema::table('final_projects', function (Blueprint $table) {
            if (!Schema::hasColumn('final_projects', 'registration_number')) {
                $table->string('registration_number', 50)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('final_projects', 'group_name')) {
                $table->string('group_name', 150)->nullable()->after('type');
            }
            if (!Schema::hasColumn('final_projects', 'major_code')) {
                $table->string('major_code', 30)->nullable()->index()->after('group_name');
            }
            if (!Schema::hasColumn('final_projects', 'grade_level')) {
                $table->unsignedTinyInteger('grade_level')->nullable()->index()->after('major_code');
            }
            if (!Schema::hasColumn('final_projects', 'background_problem')) {
                $table->text('background_problem')->nullable()->after('abstract');
            }
            if (!Schema::hasColumn('final_projects', 'product_idea')) {
                $table->text('product_idea')->nullable()->after('background_problem');
            }
            if (!Schema::hasColumn('final_projects', 'functions_benefits')) {
                $table->text('functions_benefits')->nullable()->after('product_idea');
            }
            if (!Schema::hasColumn('final_projects', 'working_mechanism')) {
                $table->text('working_mechanism')->nullable()->after('functions_benefits');
            }
            if (!Schema::hasColumn('final_projects', 'technology_materials')) {
                $table->text('technology_materials')->nullable()->after('working_mechanism');
            }
            if (!Schema::hasColumn('final_projects', 'innovation_advantages')) {
                $table->text('innovation_advantages')->nullable()->after('technology_materials');
            }
            if (!Schema::hasColumn('final_projects', 'similarity_score')) {
                $table->decimal('similarity_score', 5, 2)->nullable()->after('status');
            }
            if (!Schema::hasColumn('final_projects', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('rejection_reason')
                    ->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('final_projects', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
        });

        if (!Schema::hasTable('final_project_ai_analyses')) {
            Schema::create('final_project_ai_analyses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('final_project_id')->constrained('final_projects')->cascadeOnDelete();
                $table->unsignedInteger('attempt_number')->default(1);
                $table->decimal('overall_similarity', 5, 2)->default(0);
                $table->decimal('title_similarity', 5, 2)->default(0);
                $table->decimal('idea_similarity', 5, 2)->default(0);
                $table->decimal('function_similarity', 5, 2)->default(0);
                $table->decimal('mechanism_similarity', 5, 2)->default(0);
                $table->decimal('technology_similarity', 5, 2)->default(0);
                $table->decimal('product_similarity', 5, 2)->default(0);
                $table->decimal('problem_similarity', 5, 2)->default(0);
                $table->string('decision_tier', 30)->index(); // low_risk, warning, must_revise, auto_rejected
                $table->json('similar_projects_json')->nullable();
                $table->text('ai_recommendation')->nullable();
                $table->longText('raw_response')->nullable();
                $table->timestamp('analyzed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('final_project_ai_analyses');

        Schema::table('final_projects', function (Blueprint $table) {
            if (Schema::hasColumn('final_projects', 'approved_by')) {
                $table->dropForeign(['approved_by']);
            }
            $columns = [
                'registration_number',
                'group_name',
                'major_code',
                'grade_level',
                'background_problem',
                'product_idea',
                'functions_benefits',
                'working_mechanism',
                'technology_materials',
                'innovation_advantages',
                'similarity_score',
                'approved_by',
                'approved_at',
            ];
            $existing = array_filter($columns, fn($col) => Schema::hasColumn('final_projects', $col));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
