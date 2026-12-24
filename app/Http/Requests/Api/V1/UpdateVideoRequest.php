<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Video;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVideoRequest extends FormRequest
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
        /** @var Video|null $video */
        $video = $this->route('video');
        $ownerId = preg_quote((string) ($video?->user_id ?? $this->user()?->id), '#');
        $thumbPrefix = preg_quote(trim((string) config('skillscroll.video.thumbnail_prefix', 'thumbnails'), '/'), '#');
        $thumbMimes = array_keys(config('skillscroll.video.allowed_thumbnail_mimes', []));

        return [
            'category_id' => [
                'sometimes',
                'uuid',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'title' => ['sometimes', 'string', 'min:3', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'language' => ['sometimes', 'string', Rule::in(Video::ALLOWED_LANGUAGES)],
            'thumbnail_key' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                "regex:#^{$thumbPrefix}/{$ownerId}/[a-f0-9\\-]{36}\\.(jpg|png|webp)$#i",
            ],
            'thumbnail_mime_type' => ['sometimes', 'nullable', 'string', Rule::in($thumbMimes)],
        ];
    }
}
