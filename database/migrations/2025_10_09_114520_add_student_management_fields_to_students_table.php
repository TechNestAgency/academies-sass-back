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
        Schema::table('students', function (Blueprint $table) {
            // Parent/Guardian information
            $table->string('parent_whatsapp')->nullable()->after('parent_phone');
            $table->string('guardian_name')->nullable()->after('parent_whatsapp');
            $table->string('guardian_email')->nullable()->after('guardian_name');
            $table->string('guardian_phone')->nullable()->after('guardian_email');
            $table->string('guardian_whatsapp')->nullable()->after('guardian_phone');
            
            // Student status
            $table->enum('status', ['active', 'suspended', 'payment_overdue'])->default('active')->after('is_active');
            
            // Hours balance and subscription type
            $table->integer('hours_balance')->default(0)->after('status');
            $table->enum('subscription_type', ['monthly', 'per_hour', 'per_course'])->default('monthly')->after('hours_balance');
            $table->decimal('hourly_rate', 8, 2)->nullable()->after('subscription_type');
            $table->decimal('monthly_rate', 8, 2)->nullable()->after('hourly_rate');
            $table->decimal('course_rate', 8, 2)->nullable()->after('monthly_rate');
            
            // Payment and billing
            $table->string('payment_link')->nullable()->after('course_rate');
            $table->boolean('payment_reminders_enabled')->default(true)->after('payment_link');
            $table->timestamp('last_payment_reminder')->nullable()->after('payment_reminders_enabled');
            
            // Additional fields
            $table->string('grade_level')->nullable()->after('last_payment_reminder');
            $table->json('subjects')->nullable()->after('grade_level');
            $table->json('medical_info')->nullable()->after('subjects');
            $table->json('billing_preferences')->nullable()->after('medical_info');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'parent_whatsapp',
                'guardian_name',
                'guardian_email',
                'guardian_phone',
                'guardian_whatsapp',
                'status',
                'hours_balance',
                'subscription_type',
                'hourly_rate',
                'monthly_rate',
                'course_rate',
                'payment_link',
                'payment_reminders_enabled',
                'last_payment_reminder',
                'grade_level',
                'subjects',
                'medical_info',
                'billing_preferences'
            ]);
        });
    }
};