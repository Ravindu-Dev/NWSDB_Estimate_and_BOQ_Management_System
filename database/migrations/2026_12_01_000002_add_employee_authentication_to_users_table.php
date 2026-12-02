<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing staff need verified employee numbers and office assignments.
        // Never invent employee numbers from internal database IDs.
        if (DB::table('users')->exists()) {
            throw new RuntimeException('Existing accounts require a reviewed employee-number and office backfill before this migration can run.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_number')->unique();
            $table->foreignId('organizational_unit_id')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(true);
            $table->string('session_version', 64);
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['organizational_unit_id']);
            $table->dropUnique(['employee_number']);
            $table->dropColumn(['employee_number', 'organizational_unit_id', 'is_active', 'must_change_password', 'session_version']);
        });
    }
};
