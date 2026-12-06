<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tables', function (Blueprint $table) {
            $table->id();
            $table->string('table_number', 20)->unique();
            $table->string('type', 10)->default('public');
            $table->unsignedInteger('min_members')->default(1);
            $table->unsignedInteger('max_members')->default(4);
            $table->string('location', 100)->nullable();
            $table->string('status', 20)->default('available');
            $table->text('notes')->nullable();
            $table->string('qr_token', 64)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tables');
    }
};
