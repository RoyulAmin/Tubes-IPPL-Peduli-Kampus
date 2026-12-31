<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('requests')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('action', [
                'dibuat', 'diverifikasi', 'ditugaskan', 'dialihkan', 'status_diubah',
                'tanggapan_petugas', 'komentar_pemohon', 'catatan_internal',
                'diselesaikan', 'dibuka_kembali', 'ditutup', 'ditolak', 'klasifikasi_ai'
            ]);
            $table->enum('old_status', ['diajukan', 'diverifikasi', 'diproses', 'selesai', 'ditutup', 'ditolak'])->nullable();
            $table->enum('new_status', ['diajukan', 'diverifikasi', 'diproses', 'selesai', 'ditutup', 'ditolak'])->nullable();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('pesan')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['request_id', 'created_at'], 'idx_log_request');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_logs');
    }
};
