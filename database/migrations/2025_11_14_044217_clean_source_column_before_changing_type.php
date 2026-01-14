<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    // 1. Cleanup invalid values
    DB::table('point_transactions')
    ->whereRaw("source NOT REGEXP '^[0-9]+$'")
    ->update(['source' => null]);


    // 2. Now convert to integer
    Schema::table('point_transactions', function (Blueprint $table) {
        $table->unsignedBigInteger('source')->nullable()->change();
    });
}

public function down()
{
    Schema::table('point_transactions', function (Blueprint $table) {
        $table->string('source')->nullable()->change();
    });
}
};
