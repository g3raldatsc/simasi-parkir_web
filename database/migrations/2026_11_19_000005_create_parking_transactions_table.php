<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parking_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('slot_id')->constrained('slots')->restrictOnDelete();
            $table->foreignId('entry_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('exit_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('entered_at');
            $table->dateTime('exited_at')->nullable();   // NULL = kendaraan masih parkir
            $table->timestamps();

            // Mempercepat pencarian transaksi aktif
            $table->index(['vehicle_id', 'exited_at']);
            $table->index(['slot_id', 'exited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parking_transactions');
    }
};
