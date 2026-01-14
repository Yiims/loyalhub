<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_rules', function (Blueprint $table) {
            // One-to-one: merchant_id is primary key
            $table->unsignedBigInteger('merchant_id')->primary();
            $table->decimal('spending_min', 10, 2)->default(1.00);
            $table->integer('points_per_unit')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->foreign('merchant_id')->references('id')->on('merchants')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_rules');
    }
};
