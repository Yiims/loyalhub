<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('portal_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('merchant_id')->unique(); // 1 row per merchant
            $table->string('home_cover_image_url')->nullable();  // customer Home cover
            $table->string('banner_image_url')->nullable();      // reusable banner default
            $table->timestamps();

            // optional FK if you want:
            // $table->foreign('merchant_id')->references('id')->on('merchants')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_settings');
    }
};
