# MyPortofolio

Personal portfolio site built on Laravel 13 with an Inertia + Vue 3 frontend.

## Stack

| Layer    | Choice                                              |
| -------- | --------------------------------------------------- |
| Backend  | Laravel 13.25 (PHP 8.3)                             |
| Frontend | Vue 3 (Composition API, `<script setup>`) + Inertia 2 |
| Styling  | Tailwind CSS 3.4 + `@tailwindcss/forms`             |
| Build    | Vite 8 (`@vitejs/plugin-vue`, `laravel-vite-plugin`) |
| Auth     | Laravel Breeze (Vue stack)                          |
| Database | MySQL 8.4 — schema `myportofolio`                   |
| Routing  | Ziggy (`route()` available inside Vue via `ZiggyVue`) |
| Testing  | PHPUnit 12                                          |

Local environment is Laragon (`C:\laragon`). PHP, Composer, MySQL and Node are all on PATH.

## Commands

```bash
composer dev        # server + queue + logs + vite, all at once (preferred)
php artisan serve   # backend only  -> http://127.0.0.1:8000
npm run dev         # Vite dev server (needed for hot reload)
npm run build       # production assets into public/build
php artisan test    # full suite (25 tests)
./vendor/bin/pint   # code style (Laravel preset)
```

`composer dev` runs everything under `concurrently` with `--kill-others`, so one crash stops the lot.

## Layout

```
app/Http/Controllers/Auth/   Breeze auth controllers
app/Http/Controllers/ProfileController.php
app/Http/Controllers/ProjectController.php   Public: home + project detail
app/Http/Controllers/Admin/                  Admin dashboard + project CRUD
app/Services/ProjectService.php              All project writes + public read cache
app/Support/                                 Presenters, SEO, sanitiser, embed parser
resources/js/app.js          Inertia bootstrap — mounts Vue, Ziggy, global $t()
resources/js/Pages/          One .vue file per Inertia route
resources/js/Pages/Public/   Home / Show / Contact
resources/js/Pages/Admin/    Dashboard + Projects (Index / Create / Edit)
resources/js/Layouts/        PublicLayout / AdminLayout / AuthenticatedLayout / GuestLayout
resources/js/Components/     Shared form + UI primitives
resources/js/Composables/    useAnalytics.ts, useTranslations.js, useEmbedPreview.js
lang/en, lang/id             Translations, shared to Vue as Inertia props
resources/views/app.blade.php  The single Blade shell Inertia renders into
routes/web.php               App routes
routes/auth.php              Breeze auth routes
routes/console.php           Scheduler (nightly backups) — there is no Console\Kernel
docs/PORTFOLIO.md            CMS operating manual: setup, admin usage, deployment
```

## Portfolio CMS

The site is a database-backed CMS: `Project` (media library cover + gallery, Tiptap
rich text, embeds) with `Category`/`Tag` many-to-many. `/admin` is a custom Inertia +
Vue panel guarded by the `admin` middleware and the matching Gate; `is_admin` is a
column on `users` and is deliberately **not** fillable. Public reads are cached
forever and invalidated by a version counter on every write.

Read `docs/PORTFOLIO.md` before changing any of it — it records the deviations from
the original brief and the local environment traps (two PHP builds, missing ext-zip).

## Conventions

- **Pages are resolved by path.** `Inertia::render('Profile/Edit')` maps to
  `resources/js/Pages/Profile/Edit.vue`. Renaming a file changes the route target.
- **No API layer.** Controllers return `Inertia::render(...)` with props; do not add
  JSON endpoints unless something outside the app needs them.
- **Forms use Inertia's `useForm`**, not raw fetch/axios. Axios is not installed and
  `resources/js/bootstrap.js` does not exist — Laravel 13 dropped both. If you re-run
  a Breeze generator it may re-add `import './bootstrap'` to `app.js`; delete that line
  or the Vite build fails with `Could not resolve './bootstrap'`.
- **Reuse the components in `resources/js/Components/`** (`TextInput`, `InputLabel`,
  `InputError`, `PrimaryButton`, `Modal`, …) rather than writing new one-off inputs.
- **Tailwind is v3**, driven by `tailwind.config.js` + `postcss.config.js` with the
  `@tailwind base/components/utilities` directives in `resources/css/app.css`. Do not
  migrate to v4 syntax (`@import "tailwindcss"`) without also swapping the build plugin.
  The unused `@tailwindcss/vite` entry in `package.json` is a leftover and is not wired
  into `vite.config.js`.
- **New Tailwind class sources must be listed** in `tailwind.config.js` `content` or
  they get purged from the production build.

## Database

`.env` points at MySQL (`myportofolio`, user `root`, empty password — Laragon default).
Tests override this: `phpunit.xml` forces `sqlite` `:memory:`, so `php artisan test`
never touches the real database and needs no setup.

`database/database.sqlite` is a leftover from the initial scaffold and is unused.

After changing `.env`, run `php artisan config:clear` — a cached config will silently
keep the old connection.

## Auth

Breeze provides register, login, logout, password reset, password confirmation, and
profile update/delete. Routes live in `routes/auth.php`; the Vue screens are in
`resources/js/Pages/Auth/`.

Email verification is scaffolded but **not active** — `App\Models\User` does not
implement `MustVerifyEmail`, while `/dashboard` already carries the `verified`
middleware. Enabling verification is just adding the interface to the model.

Mail is on the `log` driver, so password-reset and verification links land in
`storage/logs/laravel.log` rather than being sent.
