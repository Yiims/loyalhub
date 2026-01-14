<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rewards', function (Blueprint $table) {
            // add boolean flag for single redemption (default false)
            if (!Schema::hasColumn('rewards', 'single_redemption')) {
                $table->boolean('single_redemption')->default(false)->after('type');
            }
            // ensure valid_to exists (you already had valid_to; if not it stays)
            if (!Schema::hasColumn('rewards', 'valid_to')) {
                $table->date('valid_to')->nullable()->after('valid_from');
            }
        });
        
    }

    public function down(): void
    {
        Schema::table('rewards', function (Blueprint $table) {
            if (Schema::hasColumn('rewards', 'single_redemption')) {
                $table->dropColumn('single_redemption');
            }
            // don't drop valid_to if other code depends on it; adjust if necessary
        });
    }
};
