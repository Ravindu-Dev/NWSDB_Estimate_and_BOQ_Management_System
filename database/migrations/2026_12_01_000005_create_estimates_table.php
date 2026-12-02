<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->unsignedInteger('next_estimate_number')->default(1);
        });
        Schema::create('estimates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->string('estimate_number');
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('estimate_date');
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->index()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['project_id', 'estimate_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimates');
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('next_estimate_number'));
    }
};
