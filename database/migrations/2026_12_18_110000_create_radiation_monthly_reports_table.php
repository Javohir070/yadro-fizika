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
        // Oylik hisobotda faqat xulosa saqlanadi: holat va sonlar o'lchovlardan hisoblanadi
        Schema::create('radiation_monthly_reports', function (Blueprint $table) {
            $table->id();
            $table->char('davr', 7)->unique(); // 2026-12
            $table->text('xulosa');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radiation_monthly_reports');
    }
};
