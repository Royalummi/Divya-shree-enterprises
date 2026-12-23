<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 20)->index();
            $table->string('email', 160)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->string('address', 300)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('purchase_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference_invoice_no', 64)->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_cost', 10, 2)->unsigned();
            $table->decimal('total_cost', 12, 2)->unsigned();
            $table->date('purchased_at');
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_logs');
        Schema::dropIfExists('suppliers');
    }
};
