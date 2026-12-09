<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('additional_report_fitness_assessments')) {
            Schema::create('additional_report_fitness_assessments', function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('additional_report_period_id');
            $table->foreign('additional_report_period_id', 'arp_fitness_period_fk')
                ->references('id')
                ->on('additional_report_periods')
                ->cascadeOnDelete();

                $table->foreignId('student_id')
                    ->constrained('students')
                    ->restrictOnDelete();

                $table->string('item_key', 50);
                $table->string('initial_value', 100)->nullable();
                $table->string('final_value', 100)->nullable();
                $table->string('minimum_target', 100)->nullable();

                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->foreignId('updated_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->timestamps();

                $table->unique(
                    ['additional_report_period_id', 'student_id', 'item_key'],
                    'ar_fitness_period_student_item_uq'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('additional_report_fitness_assessments');
    }
};
