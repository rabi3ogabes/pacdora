<?php

namespace App\Http\Middleware;

use App\Models\SeoAudit;
use App\Services\Content\ContentGenerator;
use App\Support\Settings;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'admin';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role] : null,
            ],
            'app' => fn () => [
                'name' => Settings::get('site_name'),
                'url' => url('/'),
                'ai_driver' => $user ? app(ContentGenerator::class)->driverName() : null,
                'seo_score' => $user ? SeoAudit::latestCompleted()?->score : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'payload' => fn () => $request->session()->get('payload'),
            ],
        ];
    }
}
