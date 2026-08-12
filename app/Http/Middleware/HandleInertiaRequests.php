<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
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
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'is_admin' => $request->user()->isAdmin(),
                ] : null,
            ],

            // i18n without a front-end package: the whole dictionary for the active
            // locale rides along as a shared prop and `$t()` reads it (see app.js).
            'locale' => app()->getLocale(),
            'locales' => config('portfolio.locales'),
            'translations' => fn () => $this->translations(),

            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],

            'site' => [
                'name' => config('app.name'),
                'owner' => config('portfolio.owner.name'),
                'headline' => config('portfolio.owner.headline'),
                'cv_url' => config('portfolio.owner.cv_url'),
                'email' => config('portfolio.owner.email'),
            ],

            'analytics' => [
                'enabled' => filled(config('portfolio.analytics.domain')),
                'domain' => config('portfolio.analytics.domain'),
            ],
        ];
    }

    /**
     * Flatten every PHP file in lang/{locale} into `file.key` => value.
     *
     * @return array<string, string>
     */
    protected function translations(): array
    {
        $locale = app()->getLocale();

        if (! app()->isProduction()) {
            return $this->loadTranslations($locale);
        }

        // Reading a handful of files per request is wasteful under Octane, where the
        // cache store is already warm in memory.
        return Cache::rememberForever(
            "translations:{$locale}",
            fn () => $this->loadTranslations($locale)
        );
    }

    /**
     * @return array<string, string>
     */
    protected function loadTranslations(string $locale): array
    {
        $path = lang_path($locale);

        if (! File::isDirectory($path)) {
            return [];
        }

        $lines = [];

        foreach (File::files($path) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $group = $file->getFilenameWithoutExtension();

            foreach (Arr::dot(require $file->getRealPath()) as $key => $value) {
                $lines["{$group}.{$key}"] = $value;
            }
        }

        return $lines;
    }
}
