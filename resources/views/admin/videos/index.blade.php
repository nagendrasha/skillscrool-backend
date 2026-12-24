@extends('admin.layout')

@section('title', 'Video Moderation Queue')

@section('content')
<div class="stats">
    <div class="stat">
        <div class="label">Pending Review</div>
        <div class="value" style="color:#fcd34d;">{{ $stats['pending'] }}</div>
    </div>
    <div class="stat">
        <div class="label">Approved</div>
        <div class="value" style="color:#86efac;">{{ $stats['approved'] }}</div>
    </div>
    <div class="stat">
        <div class="label">Rejected</div>
        <div class="value" style="color:#fca5a5;">{{ $stats['rejected'] }}</div>
    </div>
    <div class="stat">
        <div class="label">Removed</div>
        <div class="value" style="color:#cbd5e1;">{{ $stats['removed'] }}</div>
    </div>
    <div class="stat">
        <div class="label">Total Videos</div>
        <div class="value">{{ $stats['total'] }}</div>
    </div>
</div>

<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1rem;">
        <div class="tabs" style="margin-bottom:0;">
            <a class="tab {{ !$status ? 'active' : '' }}" href="{{ route('admin.videos.index', array_filter(['search' => $search])) }}">All</a>
            @foreach (['pending', 'approved', 'rejected', 'removed'] as $tabStatus)
                <a class="tab {{ $status === $tabStatus ? 'active' : '' }}" href="{{ route('admin.videos.index', array_filter(['status' => $tabStatus, 'search' => $search])) }}">
                    {{ ucfirst($tabStatus) }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.videos.index') }}" style="display:flex;gap:0.5rem;min-width:260px;">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" placeholder="Search by title...">
            <button type="submit" class="btn btn-ghost">Search</button>
        </form>
    </div>

    @if ($videos->isEmpty())
        <p class="muted" style="margin:1.5rem 0;">No videos found matching this filter.</p>
    @else
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Video</th>
                        <th>Creator</th>
                        <th>Category</th>
                        <th>Language</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($videos as $video)
                        <tr>
                            <td>
                                <a href="{{ route('admin.videos.show', $video->id) }}" style="font-weight:600;">{{ $video->title }}</a>
                                <div class="muted">{{ $video->created_at?->format('Y-m-d H:i') }}</div>
                            </td>
                            <td>
                                <div>{{ $video->user?->name ?? 'Unknown' }}</div>
                                <div class="muted">{{ '@' . ($video->user?->username ?? '-') }}</div>
                            </td>
                            <td>{{ $video->category?->name ?? '-' }}</td>
                            <td>{{ $video->language }}</td>
                            <td>{{ $video->duration_seconds }}s</td>
                            <td>
                                <span class="badge badge-{{ $video->status }}">{{ $video->status }}</span>
                                @if ($video->rejection_reason)
                                    <div class="muted" style="max-width:200px;margin-top:0.25rem;">{{ \Illuminate\Support\Str::limit($video->rejection_reason, 60) }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('admin.videos.show', $video->id) }}" class="btn btn-ghost">Review</a>
                                    @if ($video->status !== 'approved' || $video->trashed())
                                        <form method="POST" action="{{ route('admin.videos.approve', $video->id) }}" class="inline-form">
                                            @csrf
                                            <button type="submit" class="btn btn-approve">Approve</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            @if ($videos->previousPageUrl())
                <a href="{{ $videos->previousPageUrl() }}" class="btn btn-ghost">&larr; Prev</a>
            @endif
            <span class="muted">Page {{ $videos->currentPage() }} of {{ $videos->lastPage() }} ({{ $videos->total() }} total)</span>
            @if ($videos->nextPageUrl())
                <a href="{{ $videos->nextPageUrl() }}" class="btn btn-ghost">Next &rarr;</a>
            @endif
        </div>
    @endif
</div>
@endsection
