<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Content\ContentGenerator;
use App\Support\Settings;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function edit(ContentGenerator $generator)
    {
        return Inertia::render('Settings/Index', [
            'settings' => Settings::all(),
            'ai' => ['driver' => $generator->driverName(), 'model' => config('content.anthropic.model'), 'has_key' => filled(config('content.anthropic.api_key'))],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:60'],
            'site_tagline' => ['nullable', 'string', 'max:160'],
            'default_meta_description' => ['nullable', 'string', 'max:320'],
            'home_seo_title' => ['nullable', 'string', 'max:120'],
            'home_headline' => ['nullable', 'string', 'max:160'],
            'home_intro' => ['nullable', 'string', 'max:400'],
            'organization_name' => ['nullable', 'string', 'max:120'],
            'twitter_handle' => ['nullable', 'string', 'max:40', 'regex:/^@?[A-Za-z0-9_]+$/'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'robots_extra' => ['nullable', 'string', 'max:2000'],
            'head_scripts' => ['nullable', 'string', 'max:10000'],
            'google_site_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_-]+$/'],
            'bing_site_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_-]+$/'],
            'indexing_enabled' => ['boolean'],
            'ai_brand_voice' => ['nullable', 'string', 'max:600'],
        ]);

        Settings::put($data);

        return back()->with('success', 'Settings saved.');
    }
}
