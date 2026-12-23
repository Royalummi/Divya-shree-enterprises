<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 32)->unique();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('gst_type', 20);
            $table->decimal('taxable_amount', 10, 2)->unsigned();
            $table->decimal('cgst_amount', 10, 2)->unsigned()->default(0);
            $table->decimal('sgst_amount', 10, 2)->unsigned()->default(0);
            $table->decimal('igst_amount', 10, 2)->unsigned()->default(0);
            $table->decimal('total_amount', 10, 2)->unsigned();
            $table->string('pdf_path', 255);
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('old_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');
        Schema::dropIfExists('invoices');
    }
};
