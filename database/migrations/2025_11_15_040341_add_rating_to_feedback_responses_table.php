<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('feedback_responses', function (Blueprint $table) {
            if (!Schema::hasColumn('feedback_responses', 'rating')) {
                $table->tinyInteger('rating')->unsigned()->nullable()->after('customer_id')
                      ->comment('1-5 star rating, nullable for text-only responses');
            }
        });
    }

    public function down(): void
    {
        Schema::table('feedback_responses', function (Blueprint $table) {
            if (Schema::hasColumn('feedback_responses', 'rating')) {
                $table->dropColumn('rating');
            }
        });
    }
};
