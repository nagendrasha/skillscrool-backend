<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

class R2StorageService
{
    public function diskName(): string
    {
        return (string) config('skillscroll.video.disk', 'r2');
    }

    public function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }

    /**
     * Check whether Cloudflare R2 credentials and bucket are configured.
     */
    public function isConfigured(): bool
    {
        $diskConfig = config('filesystems.disks.'.$this->diskName(), []);

        return ! empty($diskConfig['key'])
            && ! empty($diskConfig['secret'])
            && ! empty($diskConfig['bucket'])
            && ! empty($diskConfig['endpoint']);
    }

    /**
     * Generate a user-scoped, non-guessable object key for a video.
     */
    public function generateVideoKey(string $userId, string $mimeType): string
    {
        $allowed = config('skillscroll.video.allowed_video_mimes', []);
        $extension = $allowed[$mimeType] ?? throw new RuntimeException('Unsupported video MIME type.');
        $prefix = trim((string) config('skillscroll.video.video_prefix', 'videos'), '/');

        return "{$prefix}/{$userId}/".Str::uuid().".{$extension}";
    }

    /**
     * Generate a user-scoped, non-guessable object key for a thumbnail.
     */
    public function generateThumbnailKey(string $userId, string $mimeType): string
    {
        $allowed = config('skillscroll.video.allowed_thumbnail_mimes', []);
        $extension = $allowed[$mimeType] ?? throw new RuntimeException('Unsupported thumbnail MIME type.');
        $prefix = trim((string) config('skillscroll.video.thumbnail_prefix', 'thumbnails'), '/');

        return "{$prefix}/{$userId}/".Str::uuid().".{$extension}";
    }

    /**
     * Generate a short-lived presigned PUT URL for direct mobile upload to Cloudflare R2.
     *
     * @return array{key: string, method: string, url: string, headers: array<string, mixed>, expires_at: string}
     */
    public function createPresignedUploadUrl(string $key, string $contentType, ?int $ttlSeconds = null): array
    {
        $ttl = $ttlSeconds ?? (int) config('skillscroll.video.presign_upload_ttl_seconds', 900);
        $expiresAt = now()->addSeconds($ttl);

        try {
            $presigned = $this->disk()->temporaryUploadUrl(
                $key,
                $expiresAt,
                ['ContentType' => $contentType]
            );
        } catch (Throwable $e) {
            Log::error('Failed to generate R2 presigned upload URL', [
                'disk' => $this->diskName(),
                'key' => $key,
                'error' => $e->getMessage(),
            ]);

            throw new ServiceUnavailableHttpException(
                null,
                'Cloudflare R2 storage is not configured or unavailable for presigned uploads.'
            );
        }

        return [
            'key' => $key,
            'method' => 'PUT',
            'url' => $presigned['url'],
            'headers' => array_merge($presigned['headers'] ?? [], [
                'Content-Type' => $contentType,
            ]),
            'expires_at' => $expiresAt->toISOString(),
        ];
    }

    /**
     * Resolve a playback or thumbnail URL from the configured public CDN URL
     * or via a short-lived signed GET URL.
     */
    public function resolveMediaUrl(?string $key, ?int $ttlSeconds = null): ?string
    {
        if (! $key) {
            return null;
        }

        $publicUrl = config('filesystems.disks.'.$this->diskName().'.url');
        if (is_string($publicUrl) && $publicUrl !== '') {
            return rtrim($publicUrl, '/').'/'.ltrim($key, '/');
        }

        $ttl = $ttlSeconds ?? (int) config('skillscroll.video.presign_read_ttl_seconds', 3600);

        try {
            return $this->disk()->temporaryUrl($key, now()->addSeconds($ttl));
        } catch (Throwable $e) {
            Log::warning('Unable to resolve signed R2 media URL', [
                'disk' => $this->diskName(),
                'key' => $key,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Upload a multipart file directly to R2 under the specified object key.
     */
    public function uploadFile(UploadedFile $file, string $key): string
    {
        $stored = $this->disk()->putFileAs(
            dirname($key),
            $file,
            basename($key),
            [
                'visibility' => 'private',
                'ContentType' => $file->getMimeType() ?: 'application/octet-stream',
            ]
        );

        if ($stored === false) {
            throw new ServiceUnavailableHttpException(
                null,
                'Failed to upload file to object storage.'
            );
        }

        return $key;
    }

    /**
     * Verify whether an object key exists in R2 storage.
     */
    public function exists(string $key): bool
    {
        try {
            return $this->disk()->exists($key);
        } catch (Throwable $e) {
            Log::error('Failed to check object existence in R2', [
                'disk' => $this->diskName(),
                'key' => $key,
                'error' => $e->getMessage(),
            ]);

            throw new ServiceUnavailableHttpException(
                null,
                'Unable to verify uploaded media in Cloudflare R2 storage.'
            );
        }
    }

    /**
     * Best-effort delete of an object from R2 storage.
     */
    public function delete(?string $key): bool
    {
        if (! $key) {
            return false;
        }

        try {
            return $this->disk()->delete($key);
        } catch (Throwable $e) {
            Log::warning('Failed to delete object from R2', [
                'disk' => $this->diskName(),
                'key' => $key,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
