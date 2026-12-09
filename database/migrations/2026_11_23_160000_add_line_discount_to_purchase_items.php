<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            // list_cost is the cost before the line discount. unit_cost stays the net cost after it.
            $table->decimal('list_cost', 12, 2)->nullable()->after('unit_cost');
            $table->decimal('discount_pct', 5, 2)->default(0)->after('list_cost');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn(['list_cost', 'discount_pct']);
        });
    }
};
