<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('natal_checkins')) {
            Schema::table('natal_checkins', function (Blueprint $table) {
                if (!Schema::hasColumn('natal_checkins', 'greeting_likes_count')) {
                    $table->unsignedInteger('greeting_likes_count')->default(0)->after('likes_count')->index();
                }
                if (!Schema::hasColumn('natal_checkins', 'participant_gender')) {
                    $table->string('participant_gender', 16)->nullable()->after('participant_type')->index(); // L | P | campuran
                }
                if (!Schema::hasColumn('natal_checkins', 'system_photo_score')) {
                    $table->unsignedSmallInteger('system_photo_score')->default(0)->after('greeting_likes_count')->index();
                }
                if (!Schema::hasColumn('natal_checkins', 'system_greeting_score')) {
                    $table->unsignedSmallInteger('system_greeting_score')->default(0)->after('system_photo_score')->index();
                }
                if (!Schema::hasColumn('natal_checkins', 'system_analysis_note')) {
                    $table->string('system_analysis_note', 255)->nullable()->after('system_greeting_score');
                }
                if (!Schema::hasColumn('natal_checkins', 'award_badge')) {
                    $table->string('award_badge', 150)->nullable()->after('winner_category');
                }
            });
        }

        if (Schema::hasTable('natal_checkin_members')) {
            Schema::table('natal_checkin_members', function (Blueprint $table) {
                if (!Schema::hasColumn('natal_checkin_members', 'member_gender')) {
                    $table->string('member_gender', 16)->nullable()->after('member_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('natal_checkins')) {
            Schema::table('natal_checkins', function (Blueprint $table) {
                $cols = array_filter([
                    Schema::hasColumn('natal_checkins', 'greeting_likes_count') ? 'greeting_likes_count' : null,
                    Schema::hasColumn('natal_checkins', 'participant_gender') ? 'participant_gender' : null,
                    Schema::hasColumn('natal_checkins', 'system_photo_score') ? 'system_photo_score' : null,
                    Schema::hasColumn('natal_checkins', 'system_greeting_score') ? 'system_greeting_score' : null,
                    Schema::hasColumn('natal_checkins', 'system_analysis_note') ? 'system_analysis_note' : null,
                    Schema::hasColumn('natal_checkins', 'award_badge') ? 'award_badge' : null,
                ]);
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
