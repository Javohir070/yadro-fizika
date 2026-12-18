<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RadiationFormRules;
use App\Support\RadiationCatalogs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MeasurementListRequest extends FormRequest
{
    use RadiationFormRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nuqta' => ['nullable', 'integer'],
            'holat' => ['nullable', Rule::in(array_keys(RadiationCatalogs::OLCHOV_HOLATI))],
            'sana_dan' => ['nullable', 'date_format:Y-m-d'],
            'sana_gacha' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function attributes(): array
    {
        return ['nuqta' => 'Nuqta', 'holat' => 'Holat', 'sana_dan' => 'Sanadan', 'sana_gacha' => 'Sanagacha'];
    }
}
