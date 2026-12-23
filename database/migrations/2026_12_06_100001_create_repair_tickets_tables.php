<?php

use App\Enums\RepairTicketStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 20)->index();
            $table->string('customer_email', 160)->nullable();
            $table->string('device_brand', 80);
            $table->string('device_model', 120);
            $table->string('imei_or_serial', 40)->nullable();
            $table->string('issue_category', 80);
            $table->text('problem_description');
            $table->decimal('estimated_cost', 10, 2)->unsigned()->nullable();
            $table->decimal('final_cost', 10, 2)->unsigned()->nullable();
            $table->unsignedSmallInteger('warranty_days')->default(30);
            $table->string('status', 32)->default(RepairTicketStatus::Received->value)->index();
            $table->string('technician_name', 100)->nullable();
            $table->text('diagnosis_notes')->nullable();
            $table->text('internal_admin_note')->nullable();
            $table->date('promised_ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('repair_ticket_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('old_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_ticket_logs');
        Schema::dropIfExists('repair_tickets');
    }
};
