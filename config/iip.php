<?php

/*
|--------------------------------------------------------------------------
| "Raqamli hukumat" IIP/RMP (egov) integratsiyasi
|--------------------------------------------------------------------------
| Qiymatlar .env dagi IIP_* o'zgaruvchilaridan olinadi.
*/

return [

    // Egov uchun Basic Auth. Bo'sh qolsa, API hech kimga ochilmaydi (401).
    'username' => env('IIP_USERNAME'),
    'password' => env('IIP_PASSWORD'),

    // So'rov qabul qilinadigan IP manzillar (vergul bilan, CIDR ham bo'ladi).
    // Egov serverining aniq IP manzili berilgach, faqat o'shani qoldiring.
    'allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('IIP_ALLOWED_IPS', '10.190.0.0/16'))
    ))),

    'organization' => [
        'name' => env('IIP_ORG_NAME', 'O‘zbekiston Respublikasi Fanlar akademiyasi Yadro fizikasi instituti'),
    ],

    // Paneldagi va API javobidagi sana-vaqtlar shu mintaqada (bazada app.timezone bo'yicha saqlanadi)
    'timezone' => env('IIP_TIMEZONE', 'Asia/Tashkent'),

    // So'rovda davr ko'rsatilmasa, necha kunlik o'lchovlar qaytariladi. Ma'lumot har oy kiritiladi:
    // 62 kun (31 + 31) joriy oyni va o'tgan oyni har doim to'liq qamraydi.
    'default_period_days' => (int) env('IIP_DEFAULT_PERIOD_DAYS', 62),

    // Bir so'rovda ruxsat etilgan eng uzun davr (kun)
    'max_period_days' => (int) env('IIP_MAX_PERIOD_DAYS', 366),

    // Har bir so'rovni iip_request_logs jadvaliga yozish
    'log_requests' => (bool) env('IIP_LOG_REQUESTS', true),
];
