<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estimates', fn (Blueprint $table) => $table->unsignedInteger('next_bill_number')->default(1));
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estimate_id')->constrained()->restrictOnDelete();
            $table->string('bill_number');
            $table->string('title');
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
            $table->unique(['estimate_id', 'bill_number']);
        });
        Schema::create('bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->string('row_type', 20);
            $number = $table->string('item_number', 64)->nullable();
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $number->collation('utf8mb4_bin');
            }
            $table->string('sls_code', 100)->nullable();
            $table->text('description');
            $table->string('unit', 50)->nullable();
            // SQLite NUMERIC affinity can convert exact decimal input to REAL.
            if (DB::getDriverName() === 'sqlite') {
                $table->string('quantity', 32)->nullable();
                $table->string('rate', 32)->nullable();
                $table->string('amount', 32)->nullable();
            } else {
                $table->decimal('quantity', 15, 4)->nullable();
                $table->decimal('rate', 15, 4)->nullable();
                $table->decimal('amount', 18, 2)->nullable();
            }
            $table->unsignedInteger('sort_order');
            $table->timestamps();
            $table->unique(['bill_id', 'item_number']);
            $table->index(['bill_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_items');
        Schema::dropIfExists('bills');
        Schema::table('estimates', fn (Blueprint $table) => $table->dropColumn('next_bill_number'));
    }
};
