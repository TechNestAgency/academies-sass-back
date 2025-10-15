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
            // Remove user_id foreign key and column
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            
            // Add new columns that don't exist yet
            $table->string('teacher_id')->unique()->after('id');
            $table->string('name')->after('teacher_id');
            $table->string('email')->unique()->after('name');
            $table->string('phone')->nullable()->after('email');
            $table->string('currency', 3)->default('USD')->after('hourly_rate');
            
            // Remove old columns that are no longer needed
            $table->dropColumn([
                'employee_id',
                'salary_type',
                'fixed_salary',
                'percentage_rate',
                'commission_rate',
                'is_available_for_substitute',
                'hire_date',
                'contract_end_date'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            // Add back user_id column
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->after('id');
            
            // Add back removed columns
            $table->string('employee_id')->nullable()->after('user_id');
            $table->enum('salary_type', ['fixed', 'per_hour', 'percentage'])->default('per_hour')->after('hourly_rate');
            $table->decimal('fixed_salary', 10, 2)->nullable()->after('salary_type');
            $table->decimal('percentage_rate', 5, 2)->nullable()->after('fixed_salary');
            $table->decimal('commission_rate', 5, 2)->nullable()->after('percentage_rate');
            $table->boolean('is_available_for_substitute')->default(false)->after('working_hours');
            $table->date('hire_date')->nullable()->after('total_rating_count');
            $table->date('contract_end_date')->nullable()->after('hire_date');
            
            // Remove new columns
            $table->dropColumn([
                'teacher_id',
                'name',
                'email',
                'phone',
                'currency'
            ]);
        });
    }
};
