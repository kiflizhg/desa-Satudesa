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
        Schema::create('umkm_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('business_id')->constrained('umkm_businesses')->restrictOnDelete();
            $table->string('status')->default('pending_admin')->index();
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            $table->text('delivery_address');
            $table->text('customer_note')->nullable();
            $table->unsignedBigInteger('total');
            $table->foreignId('forwarded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('forwarded_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'status']);
            $table->index(['owner_id', 'status']);
            $table->index(['buyer_id', 'created_at']);
        });
        Schema::create('umkm_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('umkm_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('umkm_products')->nullOnDelete();
            $table->string('product_name');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
            $table->index(['order_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('umkm_order_items');
        Schema::dropIfExists('umkm_orders');
    }
};
