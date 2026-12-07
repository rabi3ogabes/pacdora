<?php

namespace App\Services\Seo;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;

/**
 * Renders a public URL in-process, exactly as an anonymous visitor would receive it, without an
 * HTTP round trip. The sub-request runs with a throw-away in-memory session and no authenticated
 * user; the caller's request, session and auth state are restored afterwards.
 */
class InternalRenderer
{
    public const HEADER = 'X-Seo-Audit';

    /** @return array{status:int,html:string,ms:int,location:?string} */
    public function render(string $path): array
    {
        $app = app();
        $originalRequest = $app['request'];
        $sessionManager = $app['session'];
        $originalDriver = config('session.driver');
        $originalStores = (fn () => $this->drivers)->call($sessionManager);
        $originalStore = $app->resolved('session.store') ? $app['session.store'] : null;
        $originalUser = $app['auth']->guard()->user();

        config(['session.driver' => 'array']);
        $sessionManager->forgetDrivers();
        $app->forgetInstance('session.store');
        $app['auth']->forgetGuards();

        $request = Request::create(url($path), 'GET', server: [
            'HTTP_ACCEPT' => 'text/html',
            'HTTP_'.strtoupper(str_replace('-', '_', self::HEADER)) => '1',
        ]);
        $start = microtime(true);

        try {
            $response = $app->make(Kernel::class)->handle($request);
            $status = $response->getStatusCode();
            $html = (string) $response->getContent();
            $location = $response->headers->get('Location');
        } catch (\Throwable $e) {
            report($e);
            [$status, $html, $location] = [500, '', null];
        } finally {
            $ms = (int) round((microtime(true) - $start) * 1000);

            config(['session.driver' => $originalDriver]);
            (fn () => $this->drivers = $originalStores)->call($sessionManager);
            $app->forgetInstance('session.store');
            if ($originalStore) {
                $app->instance('session.store', $originalStore);
            }
            $app['auth']->forgetGuards();
            $app->instance('request', $originalRequest);
            Facade::clearResolvedInstance('request');
            if ($originalUser) {
                $app['auth']->guard()->setUser($originalUser);
            }
        }

        return compact('status', 'html', 'ms', 'location');
    }
}
