<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 30)->default('razorpay');
            $table->string('gateway_order_id', 100)->index();
            $table->string('gateway_payment_id', 100)->nullable()->unique();
            $table->string('gateway_signature', 200)->nullable();
            $table->decimal('amount', 10, 2)->unsigned();
            $table->char('currency', 3)->default('INR');
            $table->string('status', 30)->default('created')->index();
            $table->string('method', 40)->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 30);
            $table->string('event_id', 120)->unique();
            $table->string('event_type', 80);
            $table->boolean('signature_valid')->default(false);
            $table->timestamp('processed_at')->nullable();
            $table->json('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payments');
    }
};
