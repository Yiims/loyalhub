<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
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
