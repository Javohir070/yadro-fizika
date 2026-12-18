<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RadiationFormRules;
use App\Support\RadiationCatalogs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
{
    use RadiationFormRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'xavf_darajasi_kodi' => ['required', Rule::in(array_keys(RadiationCatalogs::avariyaDarajalari()))],
            'obyekt' => ['required', 'string', 'max:255'],
            'boshlangan_vaqt' => $this->pastLocalDateTime(),
            'tavsif' => ['required', 'string', 'max:5000'],
            'korilgan_choralar' => ['nullable', 'string', 'max:5000'],
            'xabar_berilgan_tashkilotlar' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'xavf_darajasi_kodi' => 'Xavf darajasi',
            'obyekt' => 'Obyekt',
            'boshlangan_vaqt' => 'Boshlangan vaqt',
            'tavsif' => 'Tavsif',
            'korilgan_choralar' => 'Ko‘rilgan choralar',
            'xabar_berilgan_tashkilotlar' => 'Xabar berilgan tashkilotlar',
        ];
    }
}
