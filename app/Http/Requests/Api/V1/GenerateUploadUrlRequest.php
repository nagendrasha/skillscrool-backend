<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateUploadUrlRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxVideoBytes = (int) config('skillscroll.video.max_size_mb', 100) * 1024 * 1024;
        $maxThumbBytes = (int) config('skillscroll.video.thumbnail_max_size_mb', 5) * 1024 * 1024;
        $videoMimes = array_keys(config('skillscroll.video.allowed_video_mimes', []));
        $thumbMimes = array_keys(config('skillscroll.video.allowed_thumbnail_mimes', []));

        return [
            'content_type' => ['required', 'string', Rule::in($videoMimes)],
            'file_size_bytes' => ['required', 'integer', 'min:1', 'max:'.$maxVideoBytes],
            'thumbnail_content_type' => ['nullable', 'string', Rule::in($thumbMimes)],
            'thumbnail_size_bytes' => ['nullable', 'integer', 'min:1', 'max:'.$maxThumbBytes],
        ];
    }
}
