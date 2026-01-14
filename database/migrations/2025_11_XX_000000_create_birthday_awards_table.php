<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBirthdayAwardsTable extends Migration
{
    public function up()
    {
        Schema::create('birthday_awards', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('merchant_id');
            $table->unsignedBigInteger('customer_id');
            // nullable: reward_id when we awarded a specific reward (null when awarding generic points)
            $table->unsignedBigInteger('reward_id')->nullable();
            // year to allow yearly rewards and simple dedupe
            $table->smallInteger('year')->unsigned();
            // optional: reason text e.g. 'birthday_auto_assign'
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->unique(['merchant_id','customer_id','reward_id','year'], 'ba_unique_award'); // prevents duplicate same reward/year
            // index to speed lookups
            $table->index(['merchant_id','customer_id','year']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('birthday_awards');
    }
}
