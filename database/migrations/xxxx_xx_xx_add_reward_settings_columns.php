<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRewardSettingsColumnsToRewards extends Migration
{
    public function up()
    {
        Schema::table('rewards', function (Blueprint $table) {
            $table->integer('validity_after_redeem')->nullable()->after('valid_to')->comment('days valid after redeem; null => use valid_to');
            $table->boolean('auto_assign_new_customer')->default(false)->after('validity_after_redeem');
            $table->boolean('auto_assign_birthday')->default(false)->after('auto_assign_new_customer');
            $table->boolean('hidden')->default(false)->after('auto_assign_birthday');
        });
    }

    public function down()
    {
        Schema::table('rewards', function (Blueprint $table) {
            $table->dropColumn([
                'validity_after_redeem',
                'auto_assign_new_customer',
                'auto_assign_birthday',
                'hidden'
            ]);
        });
    }
}
