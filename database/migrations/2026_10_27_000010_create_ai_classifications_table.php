<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_classifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('requests')->cascadeOnDelete();
            $table->string('model_name', 50);
            $table->foreignId('predicted_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('predicted_service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->enum('predicted_priority', ['rendah', 'sedang', 'tinggi'])->nullable();
            $table->decimal('confidence', 4, 3)->nullable();
            $table->json('raw_response')->nullable();
            $table->enum('review_status', ['menunggu', 'sesuai', 'dikoreksi'])->default('menunggu');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_classifications');
    }
};
