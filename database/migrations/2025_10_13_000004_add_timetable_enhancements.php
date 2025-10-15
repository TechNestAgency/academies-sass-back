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
        Schema::table('timetables', function (Blueprint $table) {
            $table->foreignId('room_id')->nullable()->after('lesson_id')->constrained()->onDelete('set null');
            $table->string('lesson_type')->default('individual')->after('subject'); // individual, group
            $table->integer('max_students')->default(1)->after('lesson_type');
            $table->string('color')->nullable()->after('notes'); // For UI color coding
            $table->boolean('auto_generate_lessons')->default(false)->after('is_recurring'); // Auto create lesson instances
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->foreignId('room_id')->nullable()->after('teacher_id')->constrained()->onDelete('set null');
            $table->foreignId('timetable_id')->nullable()->after('room_id')->constrained()->onDelete('set null');
            $table->string('lesson_type')->default('individual')->after('subject'); // individual, group
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('timetables', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->dropColumn(['room_id', 'lesson_type', 'max_students', 'color', 'auto_generate_lessons']);
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropForeign(['room_id', 'timetable_id']);
            $table->dropColumn(['room_id', 'timetable_id', 'lesson_type']);
        });
    }
};



