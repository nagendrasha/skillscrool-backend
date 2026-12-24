<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAdConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() && $this->user()?->is_active);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $unitRule = ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^ca-app-pub-\d{16}\/\d{10}$/'];

        return [
            'enabled' => ['sometimes', 'boolean'],
            'test_mode' => ['sometimes', 'boolean'],
            'banner_enabled' => ['sometimes', 'boolean'],
            'interstitial_enabled' => ['sometimes', 'boolean'],
            'feed_ad_interval' => ['sometimes', 'integer', 'min:2', 'max:50'],
            'interstitial_interval' => ['sometimes', 'integer', 'min:3', 'max:100'],
            'android_banner_unit_id' => $unitRule,
            'android_interstitial_unit_id' => $unitRule,
            'android_native_unit_id' => $unitRule,
            'ios_banner_unit_id' => $unitRule,
            'ios_interstitial_unit_id' => $unitRule,
            'ios_native_unit_id' => $unitRule,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            '*.regex' => 'Ad unit ID must follow the Google AdMob format: ca-app-pub-XXXXXXXXXXXXXXXX/YYYYYYYYYY.',
        ];
    }
}
