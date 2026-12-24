@extends('admin.layout')

@section('title', 'Ads & AdMob')

@section('content')
<div class="stats">
    <div class="stat">
        <div class="label">Total Impressions</div>
        <div class="value" style="color:var(--accent);">{{ number_format($stats['totals']['impressions']) }}</div>
    </div>
    <div class="stat">
        <div class="label">Total Clicks</div>
        <div class="value" style="color:#86efac;">{{ number_format($stats['totals']['clicks']) }}</div>
    </div>
    <div class="stat">
        <div class="label">Skips</div>
        <div class="value" style="color:#fcd34d;">{{ number_format($stats['totals']['skips']) }}</div>
    </div>
    <div class="stat">
        <div class="label">Overall CTR</div>
        <div class="value">{{ $stats['totals']['ctr_percent'] }}%</div>
    </div>
</div>

<div class="card">
    <h1 style="margin:0 0 0.35rem;font-size:1.3rem;">Remote AdMob Configuration</h1>
    <p class="muted" style="margin:0 0 1.25rem;">
        Update ad frequency and unit IDs without shipping a new app build. Keep <strong>Test Mode</strong> enabled during development to always serve Google&apos;s official sample test ads.
    </p>

    <form method="POST" action="{{ route('admin.ads.update') }}">
        @csrf

        <div style="display:flex;flex-wrap:wrap;gap:1.5rem;margin-bottom:1.25rem;">
            <label style="display:flex;align-items:center;gap:0.45rem;">
                <input type="checkbox" name="enabled" value="1" {{ $setting->enabled ? 'checked' : '' }}>
                <span>Ads Enabled</span>
            </label>
            <label style="display:flex;align-items:center;gap:0.45rem;">
                <input type="checkbox" name="test_mode" value="1" {{ $setting->test_mode ? 'checked' : '' }}>
                <span>Test Mode (Safe Official IDs)</span>
            </label>
            <label style="display:flex;align-items:center;gap:0.45rem;">
                <input type="checkbox" name="banner_enabled" value="1" {{ $setting->banner_enabled ? 'checked' : '' }}>
                <span>Banner Ads</span>
            </label>
            <label style="display:flex;align-items:center;gap:0.45rem;">
                <input type="checkbox" name="interstitial_enabled" value="1" {{ $setting->interstitial_enabled ? 'checked' : '' }}>
                <span>Interstitial Ads</span>
            </label>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:1rem;margin-bottom:1.25rem;">
            <div>
                <label class="muted" style="display:block;margin-bottom:0.3rem;">Feed Ad Interval (every N videos)</label>
                <input type="number" name="feed_ad_interval" min="2" max="50" value="{{ old('feed_ad_interval', $setting->feed_ad_interval) }}" style="width:100%;padding:0.55rem 0.75rem;border-radius:6px;border:1px solid var(--border);background:var(--surface-alt);color:var(--text);">
            </div>
            <div>
                <label class="muted" style="display:block;margin-bottom:0.3rem;">Interstitial Interval (every N videos)</label>
                <input type="number" name="interstitial_interval" min="3" max="100" value="{{ old('interstitial_interval', $setting->interstitial_interval) }}" style="width:100%;padding:0.55rem 0.75rem;border-radius:6px;border:1px solid var(--border);background:var(--surface-alt);color:var(--text);">
            </div>
        </div>

        <h2 style="font-size:1rem;margin:0 0 0.75rem;">Android Ad Unit IDs</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:1rem;margin-bottom:1.25rem;">
            <div>
                <label class="muted" style="display:block;margin-bottom:0.3rem;">Banner Unit ID</label>
                <input type="text" name="android_banner_unit_id" value="{{ old('android_banner_unit_id', $setting->android_banner_unit_id) }}">
            </div>
            <div>
                <label class="muted" style="display:block;margin-bottom:0.3rem;">Native Unit ID</label>
                <input type="text" name="android_native_unit_id" value="{{ old('android_native_unit_id', $setting->android_native_unit_id) }}">
            </div>
            <div>
                <label class="muted" style="display:block;margin-bottom:0.3rem;">Interstitial Unit ID</label>
                <input type="text" name="android_interstitial_unit_id" value="{{ old('android_interstitial_unit_id', $setting->android_interstitial_unit_id) }}">
            </div>
        </div>

        <h2 style="font-size:1rem;margin:0 0 0.75rem;">iOS Ad Unit IDs</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:1rem;margin-bottom:1.25rem;">
            <div>
                <label class="muted" style="display:block;margin-bottom:0.3rem;">Banner Unit ID</label>
                <input type="text" name="ios_banner_unit_id" value="{{ old('ios_banner_unit_id', $setting->ios_banner_unit_id) }}">
            </div>
            <div>
                <label class="muted" style="display:block;margin-bottom:0.3rem;">Native Unit ID</label>
                <input type="text" name="ios_native_unit_id" value="{{ old('ios_native_unit_id', $setting->ios_native_unit_id) }}">
            </div>
            <div>
                <label class="muted" style="display:block;margin-bottom:0.3rem;">Interstitial Unit ID</label>
                <input type="text" name="ios_interstitial_unit_id" value="{{ old('ios_interstitial_unit_id', $setting->ios_interstitial_unit_id) }}">
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Save AdMob Configuration</button>
    </form>
</div>

<div class="card">
    <h2 style="margin:0 0 0.75rem;font-size:1.1rem;">Performance by Placement</h2>
    <table>
        <thead>
            <tr>
                <th>Placement</th>
                <th>Impressions</th>
                <th>Clicks</th>
                <th>Skips</th>
                <th>CTR</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($stats['by_placement'] as $placement => $row)
                <tr>
                    <td><code>{{ $placement }}</code></td>
                    <td>{{ number_format($row['impressions']) }}</td>
                    <td>{{ number_format($row['clicks']) }}</td>
                    <td>{{ number_format($row['skips']) }}</td>
                    <td>{{ $row['ctr_percent'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
