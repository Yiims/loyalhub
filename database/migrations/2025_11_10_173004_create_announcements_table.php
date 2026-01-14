<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAnnouncementsTable extends Migration
{
    public function up()
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merchant_id');          // owner merchant
            $table->string('title')->nullable();
            $table->text('body')->nullable();                   // popup text content or description
            $table->string('image_url')->nullable();            // uploaded image path
            $table->enum('action_type', ['popup','internal','external'])->default('popup');
            $table->string('action_value')->nullable();         // route name (for internal) or external URL
            $table->boolean('is_active')->default(true);        // show/hide
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('merchant_id');
            $table->foreign('merchant_id')->references('id')->on('merchants')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('announcements');
    }
}
