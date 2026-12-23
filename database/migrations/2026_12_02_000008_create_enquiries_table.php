<?php

use App\Enums\EnquirySource;
use App\Enums\EnquiryStatus;
use App\Enums\PreferredContact;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 20)->index();
            $table->string('customer_email', 160)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('preferred_contact', 20)->default(PreferredContact::Phone->value);
            $table->text('customer_message')->nullable();
            $table->string('status', 30)->default(EnquiryStatus::New->value)->index();
            $table->decimal('quoted_total', 10, 2)->unsigned()->nullable();
            $table->text('customer_visible_note')->nullable();
            $table->text('internal_admin_note')->nullable();
            $table->string('source', 30)->default(EnquirySource::EnquiryCart->value)->index();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
