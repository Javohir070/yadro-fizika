<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RadiationFormRules;
use App\Support\RadiationCatalogs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMeasurementRequest extends FormRequest
{
    use RadiationFormRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'monitoring_point_id' => ['bail', 'required', 'integer', Rule::exists('monitoring_points', 'id')->where('faol', true)],
            'olchangan_vaqt' => $this->pastLocalDateTime(),
            'qiymat' => ['required', ...$this->radiationValue()],
            'xizmat' => ['required', Rule::in(array_keys(RadiationCatalogs::XIZMAT))],
            'olchagan_xodim' => ['required', 'string', 'max:150'],
            'izoh' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'monitoring_point_id' => 'O‘lchov nuqtasi',
            'olchangan_vaqt' => 'O‘lchangan vaqt',
            'qiymat' => 'Qiymat',
            'xizmat' => 'Xizmat',
            'olchagan_xodim' => 'O‘lchagan xodim',
            'izoh' => 'Izoh',
        ];
    }
}
