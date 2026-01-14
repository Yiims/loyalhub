// database/migrations/2025_11_17_000002_create_email_campaigns_table.php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merchant_id');
            $table->string('subject');
            $table->text('body');
            $table->timestamp('scheduled_at')->nullable(); // null = send now
            $table->enum('status', ['scheduled','sent','failed'])->default('scheduled');
            $table->timestamps();
            $table->index(['merchant_id','status','scheduled_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('email_campaigns');
    }
};
