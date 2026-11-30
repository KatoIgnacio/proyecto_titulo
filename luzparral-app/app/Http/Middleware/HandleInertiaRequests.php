<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Preserve the public subdirectory when the reverse proxy removes it
     * before forwarding the request to Laravel.
     */
    public function urlResolver(): Closure
    {
        return static function (Request $request): string {
            $requestUri = Str::start($request->getRequestUri(), '/');
            $applicationPath = parse_url((string) config('app.url'), PHP_URL_PATH);
            $publicPath = '/'.trim(is_string($applicationPath) ? $applicationPath : '', '/');

            if ($publicPath === '/') {
                return $requestUri;
            }

            if ($requestUri === $publicPath
                || Str::startsWith($requestUri, $publicPath.'/')
                || Str::startsWith($requestUri, $publicPath.'?')) {
                return $requestUri;
            }

            return $publicPath.($requestUri === '/' ? '/' : $requestUri);
        };
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
                'permissions' => [
                    'viewReports' => $user?->role?->canViewReports() ?? false,
                    'viewMap' => $user?->role?->canViewMap() ?? false,
                    'viewWeather' => $user?->role?->canViewWeather() ?? false,
                    'updateContingencies' => $user?->role?->canUpdateContingencies() ?? false,
                    'registerFieldReports' => $user?->role?->canRegisterFieldReports() ?? false,
                    'manageFieldReports' => $user?->role?->canManageFieldReports() ?? false,
                    'importContingencies' => $user?->role?->canImportContingencies() ?? false,
                    'viewSupplyIdentifiers' => $user?->role?->canViewSupplyIdentifiers() ?? false,
                ],
            ],
            'flash' => [
                'success' => fn (): ?string => $request->session()->get('success'),
            ],
        ];
    }
}
