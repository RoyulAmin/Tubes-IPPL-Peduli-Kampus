<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('request_id')->nullable()->constrained('requests')->cascadeOnDelete();
            $table->enum('tipe', ['status', 'tanggapan', 'penugasan', 'pengumuman', 'sistem'])->default('status');
            $table->string('judul', 100);
            $table->string('pesan', 255);
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'is_read'], 'idx_notif_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
