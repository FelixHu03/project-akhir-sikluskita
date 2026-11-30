<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('created_by_name')->nullable();
            $table->string('created_by_email')->nullable();
            $table->string('created_by_role', 20)->nullable();
            $table->string('company_name')->nullable();
        });
        Schema::create('company_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('company_name');
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('contact_phone', 20);
            $table->string('contract_period', 10);
            $table->string('service_address', 500);
            $table->decimal('estimated_volume_kg', 10, 2);
            $table->unsignedTinyInteger('pickups_per_week');
            $table->string('waste_types', 500);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('submitted')->index();
            $table->unsignedBigInteger('current_offer_id')->nullable();
            $table->unsignedBigInteger('accepted_offer_id')->nullable();
            $table->foreignId('payment_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
        Schema::create('company_offers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_request_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('company_name');
            $table->string('service_name');
            $table->unsignedBigInteger('amount');
            $table->unsignedTinyInteger('duration_months');
            $table->string('provider', 20);
            $table->string('midtrans_environment', 20)->nullable();
            $table->json('instructions');
            $table->text('terms');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('created_by_name');
            $table->string('created_by_email');
            $table->string('created_by_role', 20);
            $table->timestamps();
            $table->unique(['company_request_id', 'version']);
        });
        Schema::table('company_requests', function (Blueprint $table): void {
            $table->foreign('current_offer_id')->references('id')->on('company_offers')->restrictOnDelete();
            $table->foreign('accepted_offer_id')->references('id')->on('company_offers')->restrictOnDelete();
        });
        Schema::create('company_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_user_id')->constrained('users')->restrictOnDelete();
            $table->string('company_name');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('actor_name');
            $table->string('actor_email');
            $table->string('actor_role', 20);
            $table->string('action', 40)->index();
            $table->foreignId('company_request_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('company_offer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->json('details');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_activities');
        Schema::table('company_requests', function (Blueprint $table): void {
            $table->dropForeign(['current_offer_id']);
            $table->dropForeign(['accepted_offer_id']);
        });
        Schema::dropIfExists('company_offers');
        Schema::dropIfExists('company_requests');
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn(['created_by_name', 'created_by_email', 'created_by_role', 'company_name']);
        });
    }
};
