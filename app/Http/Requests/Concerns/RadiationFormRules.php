<?php

namespace App\Http\Requests\Concerns;

use App\Rules\LocalDateTimeNotInFuture;

/** Radiatsion monitoring formalarining umumiy qoidalari va o'zbekcha xato matnlari */
trait RadiationFormRules
{
    /** `datetime-local` maydoni: Toshkent vaqti, kelajakda emas */
    protected function pastLocalDateTime(): array
    {
        return ['bail', 'required', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s', 'after:2000-01-01', new LocalDateTimeNotInFuture];
    }

    /** decimal(14, 4) ustuniga yaxlitlanmasdan sig'adigan manfiy bo'lmagan son */
    protected function radiationValue(): array
    {
        return ['bail', 'numeric', 'decimal:0,4', 'min:0', 'max:9999999999'];
    }

    public function messages(): array
    {
        return [
            'required' => '“:attribute” maydonini to‘ldiring.',
            'string' => '“:attribute” matn bo‘lishi kerak.',
            'numeric' => '“:attribute” son bo‘lishi kerak.',
            'decimal' => '“:attribute” verguldan keyin ko‘pi bilan 4 xonali bo‘lishi kerak.',
            'min' => '“:attribute” :min dan kichik bo‘lmasligi kerak.',
            'max.numeric' => '“:attribute” :max dan oshmasligi kerak.',
            'max.string' => '“:attribute” :max belgidan oshmasligi kerak.',
            'date' => '“:attribute” noto‘g‘ri.',
            'date_format' => '“:attribute” noto‘g‘ri.',
            'after' => '“:attribute” noto‘g‘ri.',
            'after_or_equal' => '“:attribute” davr boshidan oldin bo‘lmasligi kerak.',
            'in' => '“:attribute” qiymati noto‘g‘ri.',
            'integer' => '“:attribute” qiymati noto‘g‘ri.',
            'boolean' => '“:attribute” qiymati noto‘g‘ri.',
            'exists' => '“:attribute” topilmadi yoki nofaol.',
            'gte' => '“:attribute” ogohlantirish darajasidan kichik bo‘lmasligi kerak.',
        ];
    }
}
