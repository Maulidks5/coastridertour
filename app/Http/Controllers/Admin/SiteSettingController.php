<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingController extends Controller
{
    private const EDITABLE_KEYS = [
        'site_name', 'footer_description', 'phone', 'whatsapp_number', 'whatsapp_message', 'email',
        'location', 'working_hours', 'facebook_url', 'instagram_url', 'tiktok_url', 'x_url', 'youtube_url',
        'about_eyebrow', 'about_title', 'about_description', 'about_story_title', 'about_story',
        'contact_page_eyebrow', 'contact_page_title', 'contact_page_description',
    ];

    public function edit(): Response
    {
        return Inertia::render('Admin/Cms/Settings', [
            'groups' => SiteSetting::query()
                ->whereIn('key', self::EDITABLE_KEYS)
                ->orderBy('group')
                ->orderBy('sort_order')
                ->get(['group', 'key', 'label', 'type', 'value'])
                ->groupBy('group')
                ->map(fn ($settings) => $settings->values()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $allowedKeys = SiteSetting::query()->pluck('key')->all();
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:10000'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            abort_unless(in_array($key, $allowedKeys, true), 422);
            SiteSetting::query()->where('key', $key)->update(['value' => trim((string) $value)]);
        }

        SiteSetting::forgetCache();

        return back()->with('success', 'Website content settings saved.');
    }
}
