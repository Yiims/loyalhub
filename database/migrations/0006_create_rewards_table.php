<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merchant_id');
            $table->string('title', 100);
            $table->text('description')->nullable();
            $table->integer('cost_in_points');
            $table->enum('type', ['voucher','gift'])->default('voucher');
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->string('image_url', 255)->nullable();
            $table->timestamps();

            $table->foreign('merchant_id')->references('id')->on('merchants')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rewards');
    }
};
