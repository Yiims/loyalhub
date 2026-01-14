// database/migrations/2025_11_16_000001_create_referrals_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('referrals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('merchant_id');
            $table->unsignedBigInteger('referrer_id'); // customer who refers
            $table->unsignedBigInteger('referee_id');  // new customer
            $table->enum('status', ['pending','completed','rejected'])->default('pending');
            $table->enum('trigger', ['on_join','on_first_purchase'])->default('on_join'); // copied from settings at creation time
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['merchant_id','referee_id']); // one referral per merchant for the same referee
            // $table->foreign('merchant_id')->references('id')->on('merchants')->onDelete('cascade');
            // $table->foreign('referrer_id')->references('id')->on('customers');
            // $table->foreign('referee_id')->references('id')->on('customers');
        });
    }
    public function down(): void {
        Schema::dropIfExists('referrals');
    }
};
