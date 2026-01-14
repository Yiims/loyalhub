<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_customer', function (Blueprint $table) {
            // add an integer point_balance column with default 0
            $table->integer('point_balance')->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('merchant_customer', function (Blueprint $table) {
            $table->dropColumn('point_balance');
        });
    }
};
