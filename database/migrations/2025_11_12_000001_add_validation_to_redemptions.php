<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('redemptions', function (Blueprint $table) {
            // add validation_code if missing
            if (!Schema::hasColumn('redemptions', 'validation_code')) {
                $table->string('validation_code', 64)->nullable()->after('reward_id')->index();
            }

            // add status if missing
            if (!Schema::hasColumn('redemptions', 'status')) {
                $table->string('status', 32)->default('pending')->after('validation_code');
            }

            // add used_at timestamp if missing
            if (!Schema::hasColumn('redemptions', 'used_at')) {
                $table->timestamp('used_at')->nullable()->after('status');
            }
        });
    }

    public function down()
    {
        Schema::table('redemptions', function (Blueprint $table) {
            if (Schema::hasColumn('redemptions', 'used_at')) {
                $table->dropColumn('used_at');
            }
            if (Schema::hasColumn('redemptions', 'status')) {
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('redemptions', 'validation_code')) {
                $table->dropIndex(['validation_code']); // drop index first if created
                $table->dropColumn('validation_code');
            }
        });
    }
};
