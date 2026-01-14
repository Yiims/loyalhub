<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('feedback_forms')) {
            Schema::create('feedback_forms', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('merchant_id')->index();
                $table->string('title')->nullable();        // the single question text
                $table->integer('reward_point')->default(0); // reward points for first review
                $table->timestamps();

                // If you have merchants table with FK, you can add constraint:
                // $table->foreign('merchant_id')->references('id')->on('merchants')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_forms');
    }
};
