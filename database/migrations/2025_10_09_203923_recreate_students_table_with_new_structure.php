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
        // Drop foreign key constraints first
        Schema::table('timetables', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
        });
        
        Schema::table('lesson_student', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
        });
        
        Schema::table('attendance', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
        });
        
        // Drop the existing students table
        Schema::dropIfExists('students');
        
        // Create the new students table with the updated structure
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_id')->constrained()->onDelete('cascade');
            
            // Basic student information
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('country', 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->date('date_birth')->nullable();
            $table->string('level')->nullable();
            $table->integer('package_number')->nullable();
            $table->decimal('hour_rate', 8, 2)->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->enum('subscription_type', ['monthly', 'hourly'])->default('monthly');
            
            $table->timestamps();
        });
        
        // Recreate foreign key constraints
        Schema::table('timetables', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        });
        
        Schema::table('lesson_student', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        });
        
        Schema::table('attendance', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop foreign key constraints first
        Schema::table('timetables', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
        });
        
        Schema::table('lesson_student', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
        });
        
        Schema::table('attendance', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
        });
        
        // Drop the new students table
        Schema::dropIfExists('students');
        
        // Recreate the original students table structure
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('academy_id')->constrained()->onDelete('cascade');
            $table->string('student_id')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('parent_name')->nullable();
            $table->string('parent_email')->nullable();
            $table->string('parent_phone')->nullable();
            $table->json('emergency_contact')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        
        // Recreate foreign key constraints
        Schema::table('timetables', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        });
        
        Schema::table('lesson_student', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        });
        
        Schema::table('attendance', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
        });
    }
};