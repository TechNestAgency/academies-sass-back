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
            // Add basic student fields that are missing
            $table->string('name')->nullable()->after('academy_id');
            $table->string('email')->nullable()->after('name');
            $table->string('phone')->nullable()->after('email');
            $table->date('date_birth')->nullable()->after('phone');
            $table->string('level')->nullable()->after('date_birth');
            $table->integer('package_number')->nullable()->after('level');
            $table->decimal('hour_rate', 8, 2)->nullable()->after('package_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'name',
                'email', 
                'phone',
                'date_birth',
                'level',
                'package_number',
                'hour_rate'
            ]);
        });
    }
};
