<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 30); // opening, adjustment_in, adjustment_out, purchase, sale, purchase_return, sale_return
            $table->integer('quantity');            // signed: + in, - out
            $table->unsignedInteger('quantity_after'); // batch quantity after this movement
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->nullableMorphs('reference');    // purchase / sale / return that caused it (Phase 2)
            $table->string('notes', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
