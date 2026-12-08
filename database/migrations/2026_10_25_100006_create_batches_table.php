<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('batch_no', 50);
            $table->date('expiry_date')->nullable()->index();
            // Unsigned: the database itself refuses to go below zero.
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'batch_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
