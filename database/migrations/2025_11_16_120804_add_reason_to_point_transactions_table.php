// database/migrations/2025_11_16_000010_add_reason_to_point_transactions_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('point_transactions', function (Blueprint $table) {
            // textual explanation for non-redeem earn cases
            $table->string('reason', 64)->nullable()->after('type');
            // optional: index for reporting
            $table->index(['merchant_id', 'customer_id', 'reason']);
        });
    }

    public function down(): void {
        Schema::table('point_transactions', function (Blueprint $table) {
            $table->dropIndex(['point_transactions_merchant_id_customer_id_reason_index']);
            $table->dropColumn('reason');
        });
    }
};
