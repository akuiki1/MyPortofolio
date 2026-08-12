# Portfolio CMS — operating manual

Everything below assumes the base stack described in [AGENT.md](../AGENT.md):
Laravel 13 + Inertia 2 + Vue 3 + Breeze, no Filament, no separate SPA, no REST API.

---

## 1. First run

```bash
composer install
npm install
php artisan migrate
php artisan storage:link
npm run build
```

Then grant yourself admin rights. There is no `make:filament-user` equivalent — the
flag is a plain boolean on the user Breeze already created:

```bash
php artisan tinker --execute="$u = App\Models\User::where('email','you@example.com')->firstOrFail(); $u->is_admin = true; $u->save();"
```

`is_admin` is **not** in `$fillable` on purpose, so no mass-assigned payload can ever
grant it. Set it from tinker or straight in the database.

Optional demo content:

```bash
php artisan db:seed --class=PortfolioSeeder
```

Log in at `/login`, then go to `/admin`.

---

## 2. Daily use

| Task | Where |
| --- | --- |
| Add a project | `/admin/projects/create` |
| Edit / reorder / delete | `/admin/projects` |
| Publish | set **Publish date** to now or earlier; empty = draft, future = scheduled |
| Feature on the home page | the **Feature on the home page** checkbox |
| Preview a draft | open the public URL while logged in as admin — drafts 404 for everyone else |

**Cover and gallery.** Both live in the media library, not in a column. Drop files on
the uploader (or use the button); each upload is converted to WebP in three sizes
(`thumb` 640, `medium` 1024, `large` 1920) *synchronously*, so the project is visible
publicly the moment you save — no queue worker, no artisan command. To replace a
cover, upload a new one (the collection is `singleFile`, the old one is discarded). To
remove a gallery image, click ✕ — it is only deleted when you press Save, and `undo`
brings it back before then.

The `cover_image` column still exists as a fallback for a plain path or external URL
(seeds, imports). Media wins whenever both are present.

**Embeds.** Paste a YouTube, Vimeo, Figma or CodePen URL and the preview appears next
to the field. Anything else degrades to a labelled outbound link. Detection lives in
`app/Support/MediaEmbed.php`, mirrored for the preview in
`resources/js/Composables/useEmbedPreview.js` — change both together.

**Categories and tags.** Type and press Enter. Names that do not exist are created on
save (`findOrCreateByName`), matching case-insensitively on the slug. Categories are
capped at 5 because they become the filter buttons on the home page.

---

## 3. The seven pillars, and where each one lives

### Performance

- **Query caching** — `App\Services\ProjectService` wraps every public read in
  `Cache::rememberForever`. Keys are namespaced with a version counter
  (`projects:cache-version`) that is bumped on every write, which invalidates
  parameterised keys (search terms, category filters) that `Cache::forget` cannot
  enumerate. Set `PORTFOLIO_CACHE_ENABLED=false` to bypass it while debugging.
- **Scheduled posts vs. "forever"** — a project with a future `published_at` goes live
  because the clock moved, not because anything was written, so no write can
  invalidate the entry. `nextPublishBoundary()` looks up the soonest future publish
  time and caps the TTL at exactly that moment; with nothing scheduled it is
  `rememberForever` as before. Covered by
  `PublicPortfolioTest::test_a_scheduled_project_appears_once_its_publish_time_passes`.
- **Redis** — set `CACHE_STORE=redis`. The `phpredis` extension is not present in
  Laragon's PHP build, so `predis/predis` is installed; use `REDIS_CLIENT=predis`.
  Any store works — `database` is the current default and is perfectly fine for one
  site.
- **Octane** — installed. `php artisan octane:start --server=swoole` on Linux.
  **Swoole has no Windows build**, so locally use `php artisan serve` (or
  `composer dev`), and keep Octane for the server. `octane:reload` is already in the
  deploy workflow.
- **Images** — every conversion is WebP. AVIF is possible if your GD/Imagick build
  supports it: add `->format('avif')` conversions in `App\Models\Project`.
  `spatie/image-optimizer` runs whichever of `jpegoptim`/`pngquant`/`cwebp` is on
  `PATH` and silently skips the rest — install them on the server, they are not
  available on Windows by default.
- **Code splitting** — Vite handles it. `app.blade.php` also emits a `@vite` entry for
  the current page component, so a visitor downloads the shell plus one page chunk.
  Tiptap (~400 kB) lives entirely inside the admin form chunk and never reaches the
  public site.

### CMS

Custom admin panel under `resources/js/Pages/Admin/`, `AdminLayout.vue` for the shell,
Tiptap 3 for rich text, `TokenSelector` for categories/tags, `ImageUploader` for media.
All writes go through `ProjectService` so the controllers stay at
validate → delegate → redirect.

### SEO

`App\Support\Seo` builds a `seo` prop; `resources/js/Components/SeoHead.vue` turns it
into title/description/canonical/OpenGraph/Twitter tags inside Inertia's `<Head>`.
Project pages add a schema.org **CreativeWork** JSON-LD block. `/sitemap.xml` is
generated by `SitemapController` from the same cached list; `public/robots.txt` points
at it and keeps `/admin` out of the index. Drafts get `noindex`.

### Security

- `EnsureUserIsAdmin` (alias `admin`) guards every `/admin` route; the matching Gate
  makes `can:admin` work anywhere else.
- `SecurityHeaders` adds nosniff / frame / referrer / permissions headers.
- Rich text is sanitised **on save** by `App\Support\HtmlSanitizer` (DOM allow-list) —
  the public page renders it with `v-html`, so nothing unsanitised may reach the column.
- Contact form: honeypot + link-spam heuristic + `throttle:contact`
  (3/minute, 20/day per IP) + optional reCAPTCHA v3 (`RECAPTCHA_ENABLED=true`).
- Backups: `spatie/laravel-backup`, scheduled in `routes/console.php` for 02:00 daily
  (clean at 01:30, monitor at 02:30), written to `storage/backup` via the `backup`
  disk. Add `'s3'` to `config/backup.php` → `destination.disks` for off-site copies.
  One cron entry drives it: `* * * * * cd /path && php artisan schedule:run`.

### Analytics

Plausible is injected in `app.blade.php` **only** when `PLAUSIBLE_DOMAIN` is set, for
guests, and never on `/admin*`. `resources/js/Composables/useAnalytics.ts` wraps
`window.plausible` and no-ops when the script is missing (dev, ad-blockers). Events
already wired: `Download CV`, `Contact Intent`, `Contact Submitted`, `Project Opened`,
`Outbound Link`.

### CI/CD

`.github/workflows/ci.yml` runs Pint, the build and the test suite on `main` and
`staging`. `.github/workflows/deploy.yml` builds a production bundle and rsyncs it
over SSH, then migrates and reloads. A Forge webhook alternative is in the comment at
the bottom of the file.

**Deploy is off by default.** The job is gated on a repository *variable*, so pushes
do not fail while there is no server. To switch it on (Settings → Secrets and
variables → Actions):

1. Add the secrets, per environment (`production` for `main`, `staging` for
   `staging`): `SSH_HOST`, `SSH_USER`, `SSH_PRIVATE_KEY`, `DEPLOY_PATH`, and
   optionally `SSH_PORT`.
2. Add the variable `DEPLOY_ENABLED` = `true`.

With the variable unset the job is skipped and the run shows as successful. With it
set but a secret missing, the first step fails immediately naming what is missing,
instead of dying later inside `ssh-keyscan`.

### Modularity & i18n

`app/Services` for write logic, `app/Support` for presenters and helpers,
`resources/js/Components` for shared UI. Translations are plain PHP files in
`lang/en` and `lang/id`, flattened to `file.key` and shared through Inertia props;
`$t('portfolio.home.title')` works in any template, `useTranslations()` in
`<script setup>`. `/lang/{locale}` switches and stores the choice in the session.

---

## 4. Deliberate deviations from the original spec

| Spec said | What was built | Why |
| --- | --- | --- |
| One `ProjectController` with all 7 methods | `ProjectController` (public: index, show) + `Admin\ProjectController` (CRUD) | One class cannot sanely serve both an anonymous cached listing and an authenticated admin table |
| Put `<Head>` in `GuestLayout.vue` | New `PublicLayout.vue`; `GuestLayout` untouched | Breeze uses `GuestLayout` for the centred login card — reusing it would break the auth screens |
| `Cache::forget` on write | Version-counter invalidation (plus `forget` on the two hot keys) | `forget` cannot reach keys that carry a search term or a category filter |
| Schedule in `App\Console\Kernel` | `routes/console.php` | Laravel 11+ removed the console kernel |
| `@cache` Blade directive | Not used | Not a Laravel built-in (it is a separate package), and the only Blade file left is a 25-line shell |
| `vue-select` | `TokenSelector.vue` | ~40 lines, full keyboard + ARIA support, one less dependency |
| Mailable with a Blade view | `Content(htmlString: …)` | Keeps the "no new .blade.php" rule intact |

Additional columns beyond the listed schema: `embeds` (json), `meta_title`,
`meta_description` — required by the embed and SEO features in the same spec.

---

## 5. Environment gotchas on this machine

- **Laragon runs two PHP builds.** CLI is 8.3.16; the web stack is **nginx +
  php-cgi on 8.5.3** (`[apache] Use=0` in `laragon.ini` — there is no Apache here).
  The 8.5.3 build shipped with `;extension=zip` commented out, and
  `spatie/laravel-backup`'s config evaluates `ZipArchive::CM_DEFAULT` at load time —
  which 500s *every* request. Two things were done about it:
  1. `extension=zip` is now enabled in
     `C:\laragon\bin\php\php-8.5.3-Win32-vs17-x64\php.ini` (a timestamped
     `php.ini.bak-*` sits next to it). Applying it means restarting the two
     `php-cgi.exe -b localhost:9003/9004` workers, not just reloading nginx.
  2. The package is still excluded from auto-discovery (`composer.json` →
     `dont-discover`) and registered in `bootstrap/providers.php` only when
     `extension_loaded('zip')`, so a PHP build without zip degrades to "no backup
     commands" instead of a dead site.
- **mysqldump is not on PATH** under Laragon, so `backup:run` could not dump the
  database. `config/database.php` now reads `DB_DUMP_BINARY_PATH`, set in `.env` to
  `C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin`. Leave it empty on a Linux server.
- `LOG_DEPRECATIONS_CHANNEL=null` in `.env` becomes PHP `null` and makes PHP 8.5 emit
  a deprecation on every request. `config/logging.php` now falls back with `?:`.
- **Timezone.** The publish-date field is an `<input type="datetime-local">`, which
  submits the wall clock the author is looking at, so `APP_TIMEZONE` must match the
  browser's timezone or "publish now" silently schedules into the future. This machine
  reports **Singapore Standard Time (UTC+8)**, so `.env` is set to
  `APP_TIMEZONE=Asia/Makassar`. If the Windows clock is wrong and you are really on
  WIB, fix Windows first and switch this to `Asia/Jakarta` (the repo default in
  `config/app.php`).
- `VITE_APP_NAME` is not resolving `${APP_NAME}`, so page titles end in "- Laravel".
  Set it literally in `.env` (`VITE_APP_NAME=MyPortofolio`) and rebuild.
