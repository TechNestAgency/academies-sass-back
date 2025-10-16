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
        Schema::create('timetable_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('teacher_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('academy_id')->constrained()->onDelete('cascade');
            $table->string('subject');
            $table->timestamp('start_time');
            $table->timestamp('end_time');
            $table->integer('duration'); // in minutes
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])->default('scheduled');
            $table->text('content')->nullable();
            $table->text('student_notes')->nullable();
            $table->text('teacher_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes for better performance
            $table->index(['student_id', 'start_time']);
            $table->index(['teacher_id', 'start_time']);
            $table->index(['academy_id', 'start_time']);
            $table->index(['status', 'start_time']);
            $table->index('start_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timetable_lessons');
    }
};