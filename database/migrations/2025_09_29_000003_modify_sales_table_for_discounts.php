<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'discount_type')) {
                $table->string('discount_type')->nullable()->after('tax_amount');
            }
            if (!Schema::hasColumn('sales', 'discount_value')) {
                $table->decimal('discount_value', 10, 2)->nullable()->after('discount_type');
            }
            if (!Schema::hasColumn('sales', 'loyalty_discount')) {
                $table->decimal('loyalty_discount', 10, 2)->nullable()->after('discount_value');
            }
            if (!Schema::hasColumn('sales', 'discounted_total')) {
                $table->decimal('discounted_total', 10, 2)->nullable()->after('total_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['discount_type', 'discount_value', 'loyalty_discount', 'discounted_total']);
        });
    }
};