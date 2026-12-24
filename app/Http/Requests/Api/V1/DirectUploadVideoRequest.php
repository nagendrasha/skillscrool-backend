<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Video;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DirectUploadVideoRequest extends FormRequest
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
        $maxVideoKb = (int) config('skillscroll.video.max_size_mb', 100) * 1024;
        $maxThumbKb = (int) config('skillscroll.video.thumbnail_max_size_mb', 5) * 1024;
        $maxDuration = (int) config('skillscroll.video.max_duration_seconds', 180);
        $videoMimes = implode(',', array_keys(config('skillscroll.video.allowed_video_mimes', [])));
        $thumbMimes = implode(',', array_keys(config('skillscroll.video.allowed_thumbnail_mimes', [])));

        return [
            'video' => ['required', 'file', 'mimetypes:'.$videoMimes, 'max:'.$maxVideoKb],
            'thumbnail' => ['nullable', 'file', 'mimetypes:'.$thumbMimes, 'max:'.$maxThumbKb],
            'category_id' => [
                'required',
                'uuid',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:'.$maxDuration],
            'width' => ['nullable', 'integer', 'min:1', 'max:7680'],
            'height' => ['nullable', 'integer', 'min:1', 'max:7680'],
            'language' => ['required', 'string', Rule::in(Video::ALLOWED_LANGUAGES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.exists' => 'The selected category does not exist or is inactive.',
        ];
    }
}
