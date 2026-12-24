<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Video Storage & Cloudflare R2 Settings
    |--------------------------------------------------------------------------
    */
    'video' => [
        'disk' => env('VIDEO_STORAGE_DISK', 'r2'),
        'max_size_mb' => (int) env('VIDEO_MAX_SIZE_MB', 100),
        'max_duration_seconds' => (int) env('VIDEO_MAX_DURATION_SECONDS', 180),
        'thumbnail_max_size_mb' => (int) env('VIDEO_THUMBNAIL_MAX_SIZE_MB', 5),
        'presign_upload_ttl_seconds' => (int) env('R2_PRESIGN_UPLOAD_TTL', 900),
        'presign_read_ttl_seconds' => (int) env('R2_PRESIGN_READ_TTL', 3600),
        'video_prefix' => 'videos',
        'thumbnail_prefix' => 'thumbnails',
        'allowed_video_mimes' => [
            'video/mp4' => 'mp4',
            'video/quicktime' => 'mov',
            'video/webm' => 'webm',
        ],
        'allowed_thumbnail_mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ],
    ],
];
