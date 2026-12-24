<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdSetting;
use App\Services\AdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdMonetizationController extends Controller
{
    public function __construct(
        private readonly AdService $adService
    ) {}

    public function index(): View
    {
        $setting = AdSetting::current();
        $stats = $this->adService->getStats();

        return view('admin.ads.index', compact('setting', 'stats'));
    }

    public function update(Request $request): RedirectResponse
    {
        $unitRule = ['nullable', 'string', 'max:255', 'regex:/^ca-app-pub-\d{16}\/\d{10}$/'];

        $validated = $request->validate([
            'feed_ad_interval' => ['required', 'integer', 'min:2', 'max:50'],
            'interstitial_interval' => ['required', 'integer', 'min:3', 'max:100'],
            'android_banner_unit_id' => $unitRule,
            'android_interstitial_unit_id' => $unitRule,
            'android_native_unit_id' => $unitRule,
            'ios_banner_unit_id' => $unitRule,
            'ios_interstitial_unit_id' => $unitRule,
            'ios_native_unit_id' => $unitRule,
        ]);

        $validated['enabled'] = $request->boolean('enabled');
        $validated['test_mode'] = $request->boolean('test_mode');
        $validated['banner_enabled'] = $request->boolean('banner_enabled');
        $validated['interstitial_enabled'] = $request->boolean('interstitial_enabled');

        $this->adService->updateConfig($validated, $request->user());

        return back()->with('success', 'AdMob configuration saved.');
    }
}
