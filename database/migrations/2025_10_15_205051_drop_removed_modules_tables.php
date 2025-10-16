<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, remove foreign key constraints and columns from existing tables
        if (Schema::hasTable('students')) {
            Schema::table('students', function (Blueprint $table) {
                if (Schema::hasColumn('students', 'family_id')) {
                    $table->dropForeign(['family_id']);
                    $table->dropColumn('family_id');
                }
            });
        }
        
        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table) {
                if (Schema::hasColumn('lessons', 'timetable_id')) {
                    $table->dropForeign(['timetable_id']);
                    $table->dropColumn('timetable_id');
                }
                if (Schema::hasColumn('lessons', 'room_id')) {
                    $table->dropForeign(['room_id']);
                    $table->dropColumn('room_id');
                }
            });
        }
        
        // Now drop the tables in reverse dependency order
        Schema::dropIfExists('student_billings');
        Schema::dropIfExists('families');
        Schema::dropIfExists('schedule_change_requests');
        Schema::dropIfExists('academic_calendars');
        Schema::dropIfExists('timetables');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('teacher_availability');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This migration is not reversible as we're removing functionality
        // The original migrations for these tables have been deleted
    }
};
