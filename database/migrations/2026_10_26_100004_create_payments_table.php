<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // receipt = money in from a customer, payment = money out to a supplier.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no', 30)->nullable()->unique();
            $table->string('type', 10)->index();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('method', 20)->default('cash');
            $table->date('payment_date')->index();
            $table->string('notes', 255)->nullable();
            $table->string('status', 10)->default('posted')->index();
            $table->string('void_reason', 255)->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->nullableMorphs('reference'); // the invoice a payment was taken with, if any
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
