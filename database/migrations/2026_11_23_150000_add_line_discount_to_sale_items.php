<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            // list_price is the price before the line discount. unit_price stays the net price after it.
            $table->decimal('list_price', 12, 2)->nullable()->after('unit_price');
            $table->decimal('discount_pct', 5, 2)->default(0)->after('list_price');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn(['list_price', 'discount_pct']);
        });
    }
};
