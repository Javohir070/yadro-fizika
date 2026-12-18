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
        // O'lchov nuqtalari: qayerda, nima o'lchanadi va me'yor chegaralari
        Schema::create('monitoring_points', function (Blueprint $table) {
            $table->id();
            $table->string('nomi');
            $table->string('obyekt');
            $table->string('olchov_turi', 32)->index();
            $table->string('birlik', 32);
            $table->decimal('ogohlantirish_darajasi', 14, 4)->nullable();
            $table->decimal('nazorat_darajasi', 14, 4)->nullable();
            $table->boolean('faol')->default(true);
            $table->timestamps();
        });

        // Chegaralar o'lchov paytidagi qiymati bilan saqlanadi: keyin me'yor o'zgarsa ham tarix buzilmaydi
        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitoring_point_id')->constrained()->restrictOnDelete();
            $table->dateTime('olchangan_vaqt')->index();
            $table->decimal('qiymat', 14, 4);
            $table->decimal('ogohlantirish_darajasi', 14, 4)->nullable();
            $table->decimal('nazorat_darajasi', 14, 4)->nullable();
            $table->unsignedTinyInteger('holat_kodi')->default(0)->index();
            $table->string('xizmat', 32);
            $table->string('olchagan_xodim', 150);
            $table->text('izoh')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['monitoring_point_id', 'olchangan_vaqt']);
        });

        // Avariya holatlari va ogohlantirishlar
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('xavf_darajasi_kodi');
            $table->string('obyekt');
            $table->dateTime('boshlangan_vaqt');
            $table->dateTime('tugagan_vaqt')->nullable()->index();
            $table->text('tavsif');
            $table->text('korilgan_choralar')->nullable();
            $table->text('xabar_berilgan_tashkilotlar')->nullable();
            $table->text('yakuniy_izoh')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('measurements');
        Schema::dropIfExists('monitoring_points');
    }
};
