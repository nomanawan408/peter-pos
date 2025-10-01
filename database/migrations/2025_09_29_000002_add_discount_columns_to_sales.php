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
                $table->enum('discount_type', ['percentage', 'fixed'])->nullable()->after('tax_amount');
                $table->decimal('discount_value', 10, 2)->nullable()->after('discount_type');
                $table->decimal('discount_amount', 10, 2)->nullable()->after('discount_value');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['discount_type', 'discount_value', 'discount_amount']);
        });
    }
};