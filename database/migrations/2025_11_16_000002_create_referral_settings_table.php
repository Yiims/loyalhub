// database/migrations/2025_11_16_000002_create_referral_settings_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('referral_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('merchant_id')->unique();

            // 'points' or 'reward'
            $table->enum('referrer_reward_type', ['points','reward'])->default('points');
            $table->integer('referrer_points')->nullable();
            $table->unsignedBigInteger('referrer_reward_id')->nullable(); // rewards.id

            $table->enum('referee_reward_type', ['points','reward'])->default('points');
            $table->integer('referee_points')->nullable();
            $table->unsignedBigInteger('referee_reward_id')->nullable();

            // When to award: on_join or on_first_purchase
            $table->enum('trigger', ['on_join','on_first_purchase'])->default('on_join');

            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('referral_settings');
    }
};
