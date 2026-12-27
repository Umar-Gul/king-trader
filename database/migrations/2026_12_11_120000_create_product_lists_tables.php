<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_lists', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('product_list_product', function (Blueprint $table) {
            $table->foreignId('product_list_id')->constrained('product_lists')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['product_list_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_list_product');
        Schema::dropIfExists('product_lists');
    }
};
