<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demand_lists', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('demand_list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demand_list_id')->constrained('demand_lists')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('pack_qty')->nullable();
            $table->timestamps();
            $table->unique(['demand_list_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demand_list_items');
        Schema::dropIfExists('demand_lists');
    }
};
