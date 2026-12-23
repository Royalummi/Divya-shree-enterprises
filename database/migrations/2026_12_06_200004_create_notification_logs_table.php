<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 24)->index();
            $table->string('recipient', 160);
            $table->string('event_type', 64)->index();
            $table->string('subject', 200)->nullable();
            $table->json('payload')->nullable();
            $table->string('status', 24)->default('queued')->index();
            $table->string('error_message', 300)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
