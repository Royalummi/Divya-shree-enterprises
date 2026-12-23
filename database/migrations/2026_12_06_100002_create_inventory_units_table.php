<?php

use App\Enums\InventoryUnitStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('imei_number', 20)->nullable()->unique();
            $table->string('serial_number', 64)->nullable()->index();
            $table->unsignedTinyInteger('battery_health_percent')->nullable();
            $table->string('cosmetic_grade', 32)->nullable();
            $table->decimal('purchase_cost', 10, 2)->unsigned()->nullable();
            $table->string('status', 24)->default(InventoryUnitStatus::Available->value)->index();
            $table->string('qc_notes', 300)->nullable();
            $table->timestamp('reserved_until')->nullable()->index();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_units');
    }
};
