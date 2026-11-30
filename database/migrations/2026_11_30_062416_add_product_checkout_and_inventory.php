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
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('reserved_stock')->default(0);
            $table->unsignedInteger('stock_version')->default(0);
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('kind', 20)->default('subscription')->index();
        });
        Schema::create('product_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('product_name');
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('company_name')->nullable();
            $table->string('recipient_name');
            $table->string('recipient_phone', 30);
            $table->string('recipient_address', 500);
            $table->string('unit', 10);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('pieces');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('total');
            $table->string('inventory_status', 20)->default('reserved')->index();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_orders');
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn('kind');
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['stock', 'reserved_stock', 'stock_version']);
        });
    }
};
