<?php

namespace Database\Seeders;

use App\Models\MonitoringPoint;
use Illuminate\Database\Seeder;

/**
 * Boshlang'ich o'lchov nuqtalari (hujjatdagi yo'nalishlar bo'yicha).
 * Me'yor chegaralari ATAYLAB bo'sh qoldirilgan: ularni "Yadroviy va
 * radiatsiyaviy xavfsizlik" xizmati panel orqali kiritadi.
 *
 * php artisan db:seed --class=MonitoringPointSeeder
 */
class MonitoringPointSeeder extends Seeder
{
    public function run(): void
    {
        $points = [
            ['nomi' => 'Institut hududi perimetri', 'obyekt' => 'Institut hududi', 'olchov_turi' => 'gamma_fon', 'birlik' => 'mkZv/soat'],
            ['nomi' => 'Atom reaktori binosi atrofi', 'obyekt' => 'Atom reaktori', 'olchov_turi' => 'gamma_fon', 'birlik' => 'mkZv/soat'],
            ['nomi' => 'Reaktor zali', 'obyekt' => 'Atom reaktori', 'olchov_turi' => 'reaktor_dozimetrik', 'birlik' => 'mkZv/soat'],
            ['nomi' => 'Toifalangan obyektlar ish joylari', 'obyekt' => 'Institut toifalangan obyektlari', 'olchov_turi' => 'beta_ifloslik', 'birlik' => 'zarra/(sm²·min)'],
        ];

        foreach ($points as $p) {
            MonitoringPoint::firstOrCreate(['nomi' => $p['nomi']], $p + ['faol' => true]);
        }
    }
}
