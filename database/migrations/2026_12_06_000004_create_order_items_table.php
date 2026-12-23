<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name_snapshot', 200);
            $table->string('product_sku_snapshot', 64);
            $table->string('product_type_snapshot', 30);
            $table->string('hsn_code_snapshot', 16)->default('8517');
            $table->decimal('gst_rate_snapshot', 5, 2)->unsigned()->default(18.00);
            $table->decimal('unit_price_snapshot', 10, 2)->unsigned();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('line_total', 10, 2)->unsigned();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
