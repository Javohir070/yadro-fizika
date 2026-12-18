<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RadiationFormRules;
use App\Models\MonitoringPoint;
use App\Support\RadiationCatalogs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MonitoringPointRequest extends FormRequest
{
    use RadiationFormRules {
        messages as private radiationMessages;
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $locked = $this->lockedPoint();

        return [
            'nomi' => ['required', 'string', 'max:255'],
            'obyekt' => ['required', 'string', 'max:255'],
            'olchov_turi' => ['required', Rule::in($locked ? [$locked->olchov_turi] : array_keys(RadiationCatalogs::OLCHOV_TURI))],
            'birlik' => ['required', 'string', 'max:32', ...($locked ? [Rule::in([$locked->birlik])] : [])],
            'ogohlantirish_darajasi' => ['nullable', ...$this->radiationValue()],
            'nazorat_darajasi' => [
                'nullable',
                ...$this->radiationValue(),
                ...($this->filled('ogohlantirish_darajasi') ? ['gte:ogohlantirish_darajasi'] : []),
            ],
            'faol' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        $locked = '“:attribute” o‘zgarmaydi: bu nuqtada o‘lchovlar bor. Boshqa tur yoki birlik uchun yangi nuqta oching.';

        return ($this->lockedPoint() ? ['olchov_turi.in' => $locked, 'birlik.in' => $locked] : []) + $this->radiationMessages();
    }

    public function attributes(): array
    {
        return [
            'nomi' => 'Nuqta nomi',
            'obyekt' => 'Obyekt',
            'olchov_turi' => 'O‘lchov turi',
            'birlik' => 'O‘lchov birligi',
            'ogohlantirish_darajasi' => 'Ogohlantirish darajasi',
            'nazorat_darajasi' => 'Nazorat darajasi',
            'faol' => 'Holati',
        ];
    }

    /** O'lchovi bor nuqta: tur yoki birlik o'zgarsa, egovga beriladigan eski natijalar ma'nosi buziladi */
    private function lockedPoint(): ?MonitoringPoint
    {
        $point = $this->route('point');

        return $point instanceof MonitoringPoint && $point->measurements()->exists() ? $point : null;
    }
}
