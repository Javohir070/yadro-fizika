<?php

namespace App\Rules;

use App\Support\LocalTime;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Toshkent vaqti bilan kiritilgan sana-vaqt hozirgi vaqtdan keyin bo'lmasin (sayt UTC da ishlaydi). */
class LocalDateTimeNotInFuture implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (LocalTime::parse($value)->isFuture()) {
            $fail('“:attribute” kelajakdagi vaqt bo‘lmasligi kerak.');
        }
    }
}
