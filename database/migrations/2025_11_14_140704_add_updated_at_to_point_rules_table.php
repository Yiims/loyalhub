<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('point_rules', function (Blueprint $table) {
            // Only add the column if it doesn't exist
            if (!Schema::hasColumn('point_rules', 'updated_at')) {
                $table->timestamp('updated_at')->nullable()->after('created_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('point_rules', function (Blueprint $table) {
            if (Schema::hasColumn('point_rules', 'updated_at')) {
                $table->dropColumn('updated_at');
            }
        });
    }
};
