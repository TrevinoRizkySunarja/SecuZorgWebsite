<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('employee')->index()->after('password');
            $table->string('employee_number', 30)->nullable()->unique()->after('role');
            $table->string('job_title', 100)->nullable()->after('employee_number');
            // Telefoonnummer is persoonsgegeven: versleuteld opgeslagen (encrypted cast), daarom text.
            $table->text('phone')->nullable()->after('job_title');
            $table->unsignedTinyInteger('contract_hours')->nullable()->after('phone');
            $table->boolean('active')->default(true)->index()->after('contract_hours');
            $table->timestamp('last_login_at')->nullable()->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'employee_number', 'job_title', 'phone', 'contract_hours', 'active', 'last_login_at']);
        });
    }
};
