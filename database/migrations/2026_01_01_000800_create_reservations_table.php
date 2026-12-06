<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reservation_number', 30)->unique();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 20);
            $table->unsignedInteger('guests');
            $table->string('type', 20)->default('scheduled');
            $table->date('reservation_date')->nullable();
            $table->time('reservation_time')->nullable();
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->foreignId('table_id')->nullable()->constrained()->nullOnDelete();
            $table->string('special_occasion', 30)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('confirmed');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
