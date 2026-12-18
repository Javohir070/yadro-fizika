<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RadiationFormRules;
use Illuminate\Foundation\Http\FormRequest;

class CloseIncidentRequest extends FormRequest
{
    use RadiationFormRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['yakuniy_izoh' => ['required', 'string', 'max:5000']];
    }

    public function attributes(): array
    {
        return ['yakuniy_izoh' => 'Yakuniy izoh'];
    }
}
