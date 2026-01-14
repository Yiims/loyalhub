<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRewardSettingsToRewardsTable extends Migration
{
    public function up()
    {
        Schema::table('rewards', function (Blueprint $table) {
            // add columns if they don't already exist (be defensive)
            if (! Schema::hasColumn('rewards', 'validity_after_redeem')) {
                $table->integer('validity_after_redeem')->nullable()->after('valid_to')
                      ->comment('days valid after redeem; null => use valid_to');
            }
            if (! Schema::hasColumn('rewards', 'auto_assign_new_customer')) {
                $table->boolean('auto_assign_new_customer')->default(false)->after('validity_after_redeem');
            }
            if (! Schema::hasColumn('rewards', 'auto_assign_birthday')) {
                $table->boolean('auto_assign_birthday')->default(false)->after('auto_assign_new_customer');
            }
            if (! Schema::hasColumn('rewards', 'hidden')) {
                $table->boolean('hidden')->default(false)->after('auto_assign_birthday');
            }
        });
    }

    public function down()
    {
        Schema::table('rewards', function (Blueprint $table) {
            // drop if exists
            if (Schema::hasColumn('rewards', 'validity_after_redeem')) {
                $table->dropColumn('validity_after_redeem');
            }
            if (Schema::hasColumn('rewards', 'auto_assign_new_customer')) {
                $table->dropColumn('auto_assign_new_customer');
            }
            if (Schema::hasColumn('rewards', 'auto_assign_birthday')) {
                $table->dropColumn('auto_assign_birthday');
            }
            if (Schema::hasColumn('rewards', 'hidden')) {
                $table->dropColumn('hidden');
            }
        });
    }
}
