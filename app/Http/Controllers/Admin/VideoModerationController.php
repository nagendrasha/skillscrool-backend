<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Video;
use App\Services\R2StorageService;
use App\Services\VideoModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VideoModerationController extends Controller
{
    public function __construct(
        private readonly VideoModerationService $moderationService,
        private readonly R2StorageService $storage
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $stats = $this->moderationService->getStats();
        $videos = $this->moderationService->listVideos([
            'status' => $status,
            'search' => $search,
            'per_page' => 20,
        ])->withQueryString();

        return view('admin.videos.index', compact('stats', 'videos', 'status', 'search'));
    }

    public function show(Video $video): View
    {
        $video->load(['user', 'category', 'moderationLogs.admin']);
        $videoUrl = $this->storage->resolveMediaUrl($video->video_key);
        $thumbnailUrl = $this->storage->resolveMediaUrl($video->thumbnail_key);

        return view('admin.videos.show', compact('video', 'videoUrl', 'thumbnailUrl'));
    }

    public function approve(Request $request, Video $video): RedirectResponse
    {
        try {
            $this->moderationService->approve($video, $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Video approved and published.');
    }

    public function reject(Request $request, Video $video): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->moderationService->reject($video, $request->user(), $validated['reason']);

        return back()->with('success', 'Video rejected.');
    }

    public function remove(Request $request, Video $video): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
            'delete_media' => ['nullable', 'boolean'],
        ]);

        $this->moderationService->remove(
            $video,
            $request->user(),
            $validated['reason'] ?? null,
            (bool) ($validated['delete_media'] ?? false)
        );

        return back()->with('success', 'Video removed from platform.');
    }
}
