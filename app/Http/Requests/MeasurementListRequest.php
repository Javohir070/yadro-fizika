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
            'oy' => ['nullable', 'date_format:Y-m'],
        ];
    }

    public function attributes(): array
    {
        return ['nuqta' => 'Nuqta', 'holat' => 'Holat', 'oy' => 'Oy'];
    }
}
