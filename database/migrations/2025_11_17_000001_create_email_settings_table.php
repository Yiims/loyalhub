<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('email_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merchant_id')->unique();
            // Expiring reward reminder
            $table->boolean('enable_expiring_reminder')->default(false);
            $table->unsignedInteger('remind_days_before')->default(3);
            $table->text('expiring_template')->nullable(); // blade-ish text with placeholders
            // Birthday
            $table->boolean('enable_birthday')->default(false);
            $table->text('birthday_template')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('email_settings');
    }
};
