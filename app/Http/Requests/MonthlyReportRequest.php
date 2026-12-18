<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RadiationFormRules;
use Illuminate\Foundation\Http\FormRequest;

class MonthlyReportRequest extends FormRequest
{
    use RadiationFormRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['xulosa' => ['bail', 'required', 'string', 'max:5000']];
    }

    public function attributes(): array
    {
        return ['xulosa' => 'Oylik xulosa'];
    }
}
