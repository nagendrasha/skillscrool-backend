@extends('admin.layout')

@section('title', 'Review: ' . $video->title)

@section('content')
<div style="margin-bottom:1rem;">
    <a href="{{ route('admin.videos.index') }}">&larr; Back to Moderation Queue</a>
</div>

<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:1rem;">
        <div>
            <h1 style="margin:0 0 0.35rem;font-size:1.4rem;">{{ $video->title }}</h1>
            <div class="muted">
                Uploaded by <strong>{{ $video->user?->name ?? 'Unknown' }}</strong> ({{ '@' . ($video->user?->username ?? '-') }})
                &bull; {{ $video->category?->name ?? '-' }}
                &bull; {{ $video->language }}
                &bull; {{ $video->duration_seconds }}s
            </div>
        </div>
        <span class="badge badge-{{ $video->status }}" style="font-size:0.85rem;">{{ $video->status }}</span>
    </div>

    @if ($video->description)
        <p style="margin:1rem 0 0;">{{ $video->description }}</p>
    @endif

    @if ($video->rejection_reason)
        <div class="alert alert-error" style="margin-top:1rem;margin-bottom:0;">
            <strong>Moderation Reason:</strong> {{ $video->rejection_reason }}
        </div>
    @endif

    <div style="margin-top:1.25rem;">
        @if ($videoUrl)
            <video controls poster="{{ $thumbnailUrl }}" style="max-width:100%;max-height:420px;border-radius:8px;background:#000;">
                <source src="{{ $videoUrl }}" type="{{ $video->mime_type ?? 'video/mp4' }}">
            </video>
        @else
            <div class="muted" style="padding:1rem;border:1px dashed var(--border);border-radius:8px;">
                Media preview unavailable (R2 storage URL not configured). Object key: <code>{{ $video->video_key }}</code>
            </div>
        @endif
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 1rem;font-size:1.1rem;">Moderation Actions</h2>

    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:1rem;">
        <div style="border:1px solid var(--border);border-radius:8px;padding:1rem;">
            <h3 style="margin:0 0 0.5rem;font-size:0.95rem;">Approve</h3>
            <p class="muted" style="margin:0 0 0.75rem;">Publishes the video to the public SkillScroll feed.</p>
            <form method="POST" action="{{ route('admin.videos.approve', $video->id) }}">
                @csrf
                <button type="submit" class="btn btn-approve" {{ $video->status === 'approved' && !$video->trashed() ? 'disabled' : '' }}>
                    Approve Video
                </button>
            </form>
        </div>

        <div style="border:1px solid var(--border);border-radius:8px;padding:1rem;">
            <h3 style="margin:0 0 0.5rem;font-size:0.95rem;">Reject</h3>
            <form method="POST" action="{{ route('admin.videos.reject', $video->id) }}">
                @csrf
                <textarea name="reason" rows="2" placeholder="Explain why this video was rejected (min 5 chars)..." required style="margin-bottom:0.6rem;"></textarea>
                <button type="submit" class="btn btn-reject">Reject Video</button>
            </form>
        </div>

        <div style="border:1px solid var(--border);border-radius:8px;padding:1rem;">
            <h3 style="margin:0 0 0.5rem;font-size:0.95rem;">Remove</h3>
            <form method="POST" action="{{ route('admin.videos.remove', $video->id) }}">
                @csrf
                <textarea name="reason" rows="2" placeholder="Optional removal reason..." style="margin-bottom:0.5rem;"></textarea>
                <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.82rem;color:var(--muted);margin-bottom:0.6rem;">
                    <input type="checkbox" name="delete_media" value="1"> Also delete R2 media files
                </label>
                <button type="submit" class="btn btn-remove">Remove Video</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <h2 style="margin:0 0 0.75rem;font-size:1.1rem;">Moderation History</h2>
    @if ($video->moderationLogs->isEmpty())
        <p class="muted" style="margin:0;">No moderation actions recorded yet.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Action</th>
                    <th>Transition</th>
                    <th>Reason</th>
                    <th>Admin</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($video->moderationLogs as $log)
                    <tr>
                        <td><span class="badge badge-{{ $log->action === 'restored' ? 'approved' : $log->action }}">{{ $log->action }}</span></td>
                        <td>{{ $log->from_status }} &rarr; {{ $log->to_status }}</td>
                        <td>{{ $log->reason ?? '—' }}</td>
                        <td>{{ $log->admin?->name ?? 'System' }}</td>
                        <td class="muted">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
