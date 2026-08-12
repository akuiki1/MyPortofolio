<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Site owner
    |--------------------------------------------------------------------------
    | Used in schema.org output, the public layout and the contact mailable.
    */

    'owner' => [
        'name' => env('PORTFOLIO_OWNER_NAME', 'M Rizki Syandana'),
        'headline' => env('PORTFOLIO_OWNER_HEADLINE', 'Web Developer'),
        'email' => env('PORTFOLIO_CONTACT_EMAIL', env('MAIL_FROM_ADDRESS', 'hello@example.com')),
        'cv_url' => env('PORTFOLIO_CV_URL', '/storage/cv.pdf'),
    ],

    /*
    |--------------------------------------------------------------------------
    | SEO defaults
    |--------------------------------------------------------------------------
    */

    'seo' => [
        'default_og_image' => env('PORTFOLIO_OG_IMAGE'),
        'default_description' => env(
            'PORTFOLIO_DESCRIPTION',
            'Selected work, case studies and experiments.'
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics (Plausible)
    |--------------------------------------------------------------------------
    | Leave `domain` empty to disable the snippet entirely. The script is only
    | injected for guests on non-admin routes (see app.blade.php).
    */

    'analytics' => [
        'domain' => env('PLAUSIBLE_DOMAIN'),
        'script' => env('PLAUSIBLE_SCRIPT', 'https://plausible.io/js/script.tagged-events.js'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Localisation
    |--------------------------------------------------------------------------
    | Locales offered by the language switcher. Keys must match folders in /lang.
    */

    'locales' => [
        'en' => 'English',
        'id' => 'Bahasa Indonesia',
    ],

    /*
    |--------------------------------------------------------------------------
    | Caching
    |--------------------------------------------------------------------------
    | Public listings are cached forever and invalidated on write. Set to false
    | while debugging a stubborn page.
    */

    'cache' => [
        'enabled' => env('PORTFOLIO_CACHE_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Contact form
    |--------------------------------------------------------------------------
    */

    'contact' => [
        'recipient' => env('PORTFOLIO_CONTACT_EMAIL', env('MAIL_FROM_ADDRESS', 'hello@example.com')),
        'recaptcha' => [
            'enabled' => env('RECAPTCHA_ENABLED', false),
            'min_score' => (float) env('RECAPTCHA_MIN_SCORE', 0.5),
        ],
    ],

];
