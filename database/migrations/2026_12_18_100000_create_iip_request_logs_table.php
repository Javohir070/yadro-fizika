<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iip_request_logs', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id', 100)->nullable()->index();
            $table->string('sender_pinfl', 14)->nullable()->index();
            $table->string('purpose', 500)->nullable();
            $table->string('consent', 10)->nullable();
            $table->string('params', 500)->nullable();
            $table->string('endpoint', 255);
            $table->string('method', 10);
            $table->string('ip', 45)->nullable();
            $table->unsignedSmallInteger('http_status');
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iip_request_logs');
    }
};
