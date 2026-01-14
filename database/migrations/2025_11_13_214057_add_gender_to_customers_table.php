<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGenderToCustomersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds a nullable 'gender' varchar column (male/female/other) to customers.
     */
    public function up()
    {
        Schema::table('customers', function (Blueprint $table) {
            // keep nullable to avoid breaking existing rows
            $table->string('gender', 20)->nullable()->after('name')->comment('male|female|other');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('gender');
        });
    }
}