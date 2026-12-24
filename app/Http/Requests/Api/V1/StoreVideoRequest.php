<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Video;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVideoRequest extends FormRequest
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
        $userId = preg_quote((string) $this->user()?->id, '#');
        $videoPrefix = preg_quote(trim((string) config('skillscroll.video.video_prefix', 'videos'), '/'), '#');
        $thumbPrefix = preg_quote(trim((string) config('skillscroll.video.thumbnail_prefix', 'thumbnails'), '/'), '#');
        $maxDuration = (int) config('skillscroll.video.max_duration_seconds', 180);
        $maxVideoBytes = (int) config('skillscroll.video.max_size_mb', 100) * 1024 * 1024;
        $videoMimes = array_keys(config('skillscroll.video.allowed_video_mimes', []));
        $thumbMimes = array_keys(config('skillscroll.video.allowed_thumbnail_mimes', []));

        return [
            'category_id' => [
                'required',
                'uuid',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'video_key' => [
                'required',
                'string',
                'max:255',
                "regex:#^{$videoPrefix}/{$userId}/[a-f0-9\\-]{36}\\.(mp4|mov|webm)$#i",
                Rule::unique('videos', 'video_key'),
            ],
            'thumbnail_key' => [
                'nullable',
                'string',
                'max:255',
                "regex:#^{$thumbPrefix}/{$userId}/[a-f0-9\\-]{36}\\.(jpg|png|webp)$#i",
            ],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:'.$maxDuration],
            'file_size_bytes' => ['nullable', 'integer', 'min:1', 'max:'.$maxVideoBytes],
            'mime_type' => ['nullable', 'string', Rule::in($videoMimes)],
            'thumbnail_mime_type' => ['nullable', 'string', Rule::in($thumbMimes)],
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
            'video_key.regex' => 'The video key must belong to the authenticated user and match the expected upload format.',
            'thumbnail_key.regex' => 'The thumbnail key must belong to the authenticated user and match the expected upload format.',
            'category_id.exists' => 'The selected category does not exist or is inactive.',
        ];
    }
}
