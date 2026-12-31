<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requests', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tiket', 25)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('services');
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('detail_lokasi', 200)->nullable();
            $table->string('judul', 150);
            $table->text('deskripsi');
            $table->enum('prioritas', ['rendah', 'sedang', 'tinggi'])->default('sedang');
            $table->enum('status', ['diajukan', 'diverifikasi', 'diproses', 'selesai', 'ditutup', 'ditolak'])->default('diajukan');
            $table->boolean('is_anonymous')->default(false);
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('ulasan')->nullable();
            $table->timestamp('rated_at')->nullable();
            $table->timestamp('first_responded_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index('status', 'idx_status');
            $table->index(['user_id', 'created_at'], 'idx_user_created');
            $table->index(['status', 'created_at'], 'idx_public_feed');
            $table->index(['assigned_to', 'status'], 'idx_assigned_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requests');
    }
};
