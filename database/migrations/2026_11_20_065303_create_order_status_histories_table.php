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
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('status_sebelum')->nullable();
            $table->string('status_sesudah');
            $table->string('aktor_layanan');
            $table->string('aktor_id')->nullable();
            $table->string('aktor_nama')->nullable();
            $table->uuid('command_id')->nullable()->unique();
            $table->text('alasan')->nullable();
            $table->timestamp('terjadi_pada');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};
