// database/migrations/2025_11_16_000500_add_award_flags_to_referrals_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('referrals', function (Blueprint $table) {
      $table->timestamp('referee_awarded_at')->nullable()->after('status');
      $table->timestamp('referrer_awarded_at')->nullable()->after('referee_awarded_at');
      // optional: keep status values: pending / completed
      // $table->index(['merchant_id','referee_id']);
    });
  }
  public function down(): void {
    Schema::table('referrals', function (Blueprint $table) {
      $table->dropColumn(['referee_awarded_at','referrer_awarded_at']);
    });
  }
};
