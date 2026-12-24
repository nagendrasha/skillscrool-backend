<?php

namespace App\Http\Requests\Api\V1;

use App\Models\AdEvent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordAdEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'placement' => ['required', 'string', Rule::in(AdEvent::PLACEMENTS)],
            'event_type' => ['required', 'string', Rule::in(AdEvent::EVENT_TYPES)],
            'platform' => ['nullable', 'string', Rule::in(['android', 'ios', 'web'])],
            'ad_unit_id' => ['nullable', 'string', 'max:255'],
        ];
    }
}
