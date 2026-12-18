<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Sayt UTC da ishlaydi, xodimlar va egov esa Toshkent vaqti bilan ishlaydi.
 * Radiatsion monitoring modulida vaqt faqat shu klass orqali o'giriladi.
 */
final class LocalTime
{
    private const MONTHS = [
        1 => 'Yanvar', 'Fevral', 'Mart', 'Aprel', 'May', 'Iyun',
        'Iyul', 'Avgust', 'Sentabr', 'Oktabr', 'Noyabr', 'Dekabr',
    ];

    public static function now(): Carbon
    {
        return now(config('iip.timezone'));
    }

    /** Mahalliy sana (yoki sana-vaqt) matni — mahalliy mintaqadagi vaqt sifatida */
    public static function parse(string $value): Carbon
    {
        return Carbon::parse($value, config('iip.timezone'));
    }

    /** Mahalliy vaqtni bazada saqlanadigan mintaqaga o'girish */
    public static function toApp(string|CarbonInterface $value): Carbon
    {
        $local = is_string($value) ? self::parse($value) : Carbon::instance($value);

        return $local->copy()->setTimezone(config('app.timezone'));
    }

    /** Bazadagi vaqtni mahalliy ko'rinishda chiqarish */
    public static function format(?CarbonInterface $value, string $format = 'd.m.Y H:i'): ?string
    {
        return $value?->copy()->setTimezone(config('iip.timezone'))->format($format);
    }

    /** "Dekabr 2026" — vaqt Toshkent bo'yicha qaysi oyga tushishi */
    public static function month(CarbonInterface $value): string
    {
        $local = $value->copy()->setTimezone(config('iip.timezone'));

        return self::MONTHS[$local->month].' '.$local->year;
    }
}
