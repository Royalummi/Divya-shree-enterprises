<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('hsn_code', 16)->default('8517')->after('warranty_days');
            $table->decimal('gst_rate', 5, 2)->unsigned()->default(18.00)->after('hsn_code');
            $table->boolean('allow_direct_checkout')->default(true)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['hsn_code', 'gst_rate', 'allow_direct_checkout']);
        });
    }
};
