<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // We'll add a check to see if the column exists first
        if (Schema::hasColumn('users', 'all_permissions')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('all_permissions');
            });
        }
    }

    public function down(): void
    {
        // We don't want to recreate this column as it's not needed
        // The permissions are handled by Spatie's permission tables
    }
};