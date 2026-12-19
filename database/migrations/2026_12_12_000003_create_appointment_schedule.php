<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('pet_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('appointment_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('service_minutes');
            $table->unsignedSmallInteger('buffer_minutes')->default(15);
            $table->unsignedSmallInteger('reserved_minutes');
            $table->decimal('total_price', 10, 2);
            $table->string('status', 16)->default('pending');
            $table->string('payment_status', 16)->default('unpaid');
            $table->string('payment_method', 20)->default('cash');
            $table->text('instructions')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
            $table->index(['appointment_date', 'status', 'start_time', 'end_time'], 'appointments_availability');
            $table->index(['user_id', 'appointment_date']);
        });

        Schema::create('appointment_service', function (Blueprint $table) {
            $table->foreignId('appointment_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->string('service_name', 120);
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('duration_minutes');
            $table->primary(['appointment_id', 'service_id']);
        });

        Schema::create('appointment_days', function (Blueprint $table) {
            $table->date('appointment_date')->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_days');
        Schema::dropIfExists('appointment_service');
        Schema::dropIfExists('appointments');
    }
};
