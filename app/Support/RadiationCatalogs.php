<?php

namespace App\Support;

/**
 * Ma'lumotnomalar. TYning "Foydalaniladigan ma'lumotnomalar ro'yxati"
 * bo'limi bilan bir xil bo'lishi shart.
 */
final class RadiationCatalogs
{
    /** O'lchov turlari: kod => [nomi, standart birligi] */
    public const OLCHOV_TURI = [
        'gamma_fon' => ['Gamma fon (institut hududi)', 'mkZv/soat'],
        'beta_ifloslik' => ['Ish joylari beta ifloslik darajasi', 'zarra/(sm²·min)'],
        'reaktor_dozimetrik' => ['Atom reaktori dozimetrik nazorati', 'mkZv/soat'],
    ];

    /** O'lchov natijasining holati */
    public const OLCHOV_HOLATI = [
        0 => 'Me’yor belgilanmagan',
        1 => 'Me’yorda',
        2 => 'Ogohlantirish darajasida',
        3 => 'Nazorat darajasidan oshgan',
    ];

    /** Umumiy radiatsion vaziyat va avariya holatlarining xavf darajasi */
    public const XAVF_DARAJASI = [
        1 => 'Me’yorda',
        2 => 'Ogohlantirish',
        3 => 'Avariya xavfi',
        4 => 'Avariya holati',
    ];

    /** O'lchovni o'tkazgan xizmat */
    public const XIZMAT = [
        'yrx' => '“Yadroviy va radiatsiyaviy xavfsizlik” xizmati',
        'dozimetrik' => 'Atom reaktorining “Dozimetrik” xizmati',
    ];

    public static function olchovTuriNomi(?string $code): ?string
    {
        return self::OLCHOV_TURI[$code][0] ?? null;
    }

    /** Avariya holatiga beriladigan darajalar: 1 ("Me'yorda") dan boshqa hammasi */
    public static function avariyaDarajalari(): array
    {
        return array_diff_key(self::XAVF_DARAJASI, [1 => true]);
    }
}
