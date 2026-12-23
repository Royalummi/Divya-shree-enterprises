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
        Schema::create('phone_specs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('model_name', 120)->index();
            $table->unsignedSmallInteger('storage_gb')->nullable();
            $table->unsignedTinyInteger('ram_gb')->nullable();
            $table->string('color', 60)->nullable();
            $table->unsignedTinyInteger('battery_health_percent')->nullable();
            $table->string('condition_grade', 30)->index();
            $table->string('network_type', 20)->nullable();
            $table->char('imei_last_4', 4)->nullable();
            $table->text('repair_summary')->nullable();
            $table->string('included_accessories', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('phone_specs');
    }
};
