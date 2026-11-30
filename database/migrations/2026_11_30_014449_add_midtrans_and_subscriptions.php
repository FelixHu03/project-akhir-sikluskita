<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('provider', 20)->default('manual')->index();
            $table->unsignedTinyInteger('duration_months')->default(1);
            $table->string('midtrans_environment', 20)->nullable();
            $table->text('snap_token')->nullable();
            $table->string('gateway_status', 40)->nullable();
            $table->string('gateway_transaction_id', 100)->nullable()->index();
            $table->string('gateway_payment_type', 50)->nullable();
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();
            $table->string('plan', 30)->nullable();
            $table->string('service_name');
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspension_reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn([
                'provider', 'duration_months', 'midtrans_environment', 'snap_token',
                'gateway_status', 'gateway_transaction_id', 'gateway_payment_type',
            ]);
        });
    }
};
