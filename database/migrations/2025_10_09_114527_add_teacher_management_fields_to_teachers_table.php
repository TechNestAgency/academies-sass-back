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
        Schema::table('teachers', function (Blueprint $table) {
            // Subjects and levels
            $table->json('subjects')->nullable()->after('specialization');
            $table->json('grade_levels')->nullable()->after('subjects');
            $table->json('teaching_levels')->nullable()->after('grade_levels');
            
            // Salary information
            $table->enum('salary_type', ['fixed', 'per_hour', 'percentage'])->default('per_hour')->after('hourly_rate');
            $table->decimal('fixed_salary', 10, 2)->nullable()->after('salary_type');
            $table->decimal('percentage_rate', 5, 2)->nullable()->after('fixed_salary');
            $table->decimal('commission_rate', 5, 2)->nullable()->after('percentage_rate');
            
            // Schedule and availability
            $table->json('availability')->nullable()->after('commission_rate');
            $table->json('working_hours')->nullable()->after('availability');
            $table->boolean('is_available_for_substitute')->default(false)->after('working_hours');
            
            // Performance tracking
            $table->integer('total_lessons_taught')->default(0)->after('is_available_for_substitute');
            $table->decimal('average_rating', 3, 2)->nullable()->after('total_lessons_taught');
            $table->integer('total_rating_count')->default(0)->after('average_rating');
            
            // Additional information
            $table->date('hire_date')->nullable()->after('total_rating_count');
            $table->date('contract_end_date')->nullable()->after('hire_date');
            $table->json('certifications')->nullable()->after('contract_end_date');
            $table->json('languages')->nullable()->after('certifications');
            $table->text('notes')->nullable()->after('languages');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->dropColumn([
                'subjects',
                'grade_levels',
                'teaching_levels',
                'salary_type',
                'fixed_salary',
                'percentage_rate',
                'commission_rate',
                'availability',
                'working_hours',
                'is_available_for_substitute',
                'total_lessons_taught',
                'average_rating',
                'total_rating_count',
                'hire_date',
                'contract_end_date',
                'certifications',
                'languages',
                'notes'
            ]);
        });
    }
};