<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 20)->index();
            $table->string('customer_email', 160)->nullable();
            $table->json('shipping_address_snapshot');
            $table->string('billing_gstin', 15)->nullable();
            $table->decimal('subtotal', 10, 2)->unsigned();
            $table->decimal('discount_total', 10, 2)->unsigned()->default(0);
            $table->decimal('shipping_total', 10, 2)->unsigned()->default(0);
            $table->decimal('gst_total', 10, 2)->unsigned()->default(0);
            $table->decimal('grand_total', 10, 2)->unsigned();
            $table->string('payment_method', 30)->default(PaymentMethod::Razorpay->value);
            $table->string('payment_status', 30)->default(PaymentStatus::Pending->value)->index();
            $table->string('order_status', 30)->default(OrderStatus::PendingPayment->value)->index();
            $table->string('courier_name', 100)->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
