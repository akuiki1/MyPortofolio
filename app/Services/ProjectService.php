<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use App\Support\HtmlSanitizer;
use App\Support\ProjectPresenter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * All project write logic and all public-facing read caching lives here so the
 * controllers stay thin (validate -> delegate -> redirect/render).
 */
class ProjectService
{
    /**
     * Every cache key is namespaced with this counter. Bumping it invalidates the
     * whole family in one write — including keys that carry a search term or a
     * page number, which `Cache::forget()` cannot enumerate.
     */
    public const CACHE_VERSION_KEY = 'projects:cache-version';

    /**
     * Timestamp of the next project that becomes visible on its own, without any
     * write happening. Cached entries may never outlive it.
     */
    public const NEXT_PUBLISH_KEY = 'projects:next-publish-at';

    /*
    |--------------------------------------------------------------------------
    | Reads (cached)
    |--------------------------------------------------------------------------
    */

    /**
     * Payload for the public landing page.
     *
     * @param  array{category?: ?string, search?: ?string}  $filters
     */
    public function publicIndex(array $filters = []): array
    {
        $filters = array_filter([
            'category' => $filters['category'] ?? null,
            'search' => $filters['search'] ?? null,
        ]);

        return $this->remember('index:'.md5(json_encode($filters)), function () use ($filters) {
            $projects = Project::query()
                ->with(['categories', 'tags', 'media'])
                ->published()
                ->when(
                    $filters['category'] ?? null,
                    fn ($query, $slug) => $query->whereHas('categories', fn ($q) => $q->where('slug', $slug))
                )
                ->search($filters['search'] ?? null)
                ->ordered()
                ->get();

            return [
                'projects' => $projects->map(fn (Project $p) => ProjectPresenter::card($p))->all(),
                'featured' => $projects->where('is_featured', true)
                    ->take(3)
                    ->map(fn (Project $p) => ProjectPresenter::card($p))
                    ->values()
                    ->all(),
                'categories' => Category::query()
                    ->withCount(['projects' => fn ($q) => $q->published()])
                    // whereHas rather than having(): SQLite rejects HAVING without
                    // a GROUP BY, and the test suite runs on SQLite.
                    ->whereHas('projects', fn ($q) => $q->published())
                    ->orderBy('name')
                    ->get()
                    ->map(fn (Category $c) => [
                        'id' => $c->id,
                        'name' => $c->name,
                        'slug' => $c->slug,
                        'projects_count' => $c->projects_count,
                    ])
                    ->all(),
            ];
        });
    }

    /**
     * Payload for a single public project page, plus up to three siblings.
     */
    public function publicShow(Project $project): array
    {
        return $this->remember("show:{$project->slug}", function () use ($project) {
            $project->load(['categories', 'tags', 'media', 'user']);

            $related = Project::query()
                ->with(['categories', 'tags', 'media'])
                ->published()
                ->whereKeyNot($project->getKey())
                ->when($project->categories->isNotEmpty(), fn ($query) => $query->whereHas(
                    'categories',
                    fn ($q) => $q->whereIn('categories.id', $project->categories->pluck('id'))
                ))
                ->ordered()
                ->take(3)
                ->get();

            return [
                'project' => ProjectPresenter::detail($project),
                'related' => $related->map(fn (Project $p) => ProjectPresenter::card($p))->all(),
            ];
        });
    }

    /**
     * Published projects for the sitemap — cheap, cached with everything else.
     *
     * @return list<array{slug: string, updated_at: string, published_at: ?string}>
     */
    public function sitemapEntries(): array
    {
        return $this->remember('sitemap', fn () => Project::query()
            ->published()
            ->ordered()
            ->get(['slug', 'updated_at', 'published_at'])
            ->map(fn (Project $p) => [
                'slug' => $p->slug,
                'updated_at' => $p->updated_at?->toAtomString(),
                'published_at' => $p->published_at?->toAtomString(),
            ])
            ->all());
    }

    /*
    |--------------------------------------------------------------------------
    | Writes
    |--------------------------------------------------------------------------
    */

    public function store(User $author, array $data): Project
    {
        $project = DB::transaction(function () use ($author, $data) {
            $project = new Project($this->attributes($data));
            $project->user_id = $author->id;
            $project->slug = $this->uniqueSlug($data['slug'] ?? $data['title']);
            $project->order = $data['order'] ?? ((int) Project::max('order') + 1);
            $project->save();

            $this->syncTaxonomies($project, $data);

            return $project;
        });

        $this->syncMedia($project, $data);
        $this->flushCache();

        return $project->refresh();
    }

    public function update(Project $project, array $data): Project
    {
        DB::transaction(function () use ($project, $data) {
            $project->fill($this->attributes($data));

            if (filled($data['slug'] ?? null) && $data['slug'] !== $project->slug) {
                $project->slug = $this->uniqueSlug($data['slug'], $project->id);
            }

            $project->save();

            $this->syncTaxonomies($project, $data);
        });

        $this->syncMedia($project, $data);
        $this->flushCache();

        return $project->refresh();
    }

    public function destroy(Project $project): void
    {
        // Media rows and their files are removed by the media library observer.
        $project->delete();

        $this->flushCache();
    }

    /**
     * Swap this project's position with its neighbour.
     */
    public function move(Project $project, string $direction): void
    {
        $neighbour = Project::query()
            ->when(
                $direction === 'up',
                fn ($q) => $q->where('order', '<', $project->order)->orderByDesc('order'),
                fn ($q) => $q->where('order', '>', $project->order)->orderBy('order'),
            )
            ->first();

        if (! $neighbour) {
            return;
        }

        DB::transaction(function () use ($project, $neighbour) {
            [$project->order, $neighbour->order] = [$neighbour->order, $project->order];
            $project->save();
            $neighbour->save();
        });

        $this->flushCache();
    }

    /*
    |--------------------------------------------------------------------------
    | Cache plumbing
    |--------------------------------------------------------------------------
    */

    public function flushCache(): void
    {
        Cache::forget($this->key('index:'.md5('[]')));
        Cache::forget($this->key('sitemap'));
        Cache::forget(self::NEXT_PUBLISH_KEY);

        Cache::forever(self::CACHE_VERSION_KEY, $this->cacheVersion() + 1);
    }

    private function remember(string $suffix, \Closure $callback): array
    {
        if (! config('portfolio.cache.enabled', true)) {
            return $callback();
        }

        $key = $this->key($suffix);
        $boundary = $this->nextPublishBoundary();

        // A scheduled project starts being visible because the clock moved, not
        // because anything was written — so nothing can invalidate the entry for
        // us. Cache forever only while no project is waiting in the wings.
        return $boundary
            ? Cache::remember($key, $boundary, $callback)
            : Cache::rememberForever($key, $callback);
    }

    /**
     * The soonest future `published_at`, or null when nothing is scheduled.
     */
    private function nextPublishBoundary(): ?Carbon
    {
        $next = Cache::get(self::NEXT_PUBLISH_KEY, false);

        // `false` = never computed. A cached timestamp that is now in the past
        // means that project went live, so the next one has to be looked up.
        if ($next === false || ($next !== null && Carbon::parse($next)->isPast())) {
            $next = Project::query()
                ->whereNotNull('published_at')
                ->where('published_at', '>', now())
                ->min('published_at');

            Cache::forever(self::NEXT_PUBLISH_KEY, $next);
        }

        return $next ? Carbon::parse($next) : null;
    }

    private function key(string $suffix): string
    {
        return sprintf('projects:v%d:%s:%s', $this->cacheVersion(), app()->getLocale(), $suffix);
    }

    private function cacheVersion(): int
    {
        return (int) Cache::rememberForever(self::CACHE_VERSION_KEY, fn () => 1);
    }

    /*
    |--------------------------------------------------------------------------
    | Internals
    |--------------------------------------------------------------------------
    */

    private function attributes(array $data): array
    {
        return [
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'description' => HtmlSanitizer::clean($data['description'] ?? null),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'published_at' => $data['published_at'] ?? null,
            'embeds' => $this->normaliseEmbeds($data['embeds'] ?? []),
        ];
    }

    private function normaliseEmbeds(mixed $embeds): ?array
    {
        $normalised = collect(is_array($embeds) ? $embeds : [])
            ->map(fn ($embed) => [
                'url' => trim((string) (is_array($embed) ? ($embed['url'] ?? '') : $embed)),
                'title' => trim((string) (is_array($embed) ? ($embed['title'] ?? '') : '')),
            ])
            ->filter(fn (array $embed) => $embed['url'] !== '')
            ->values()
            ->all();

        return $normalised ?: null;
    }

    private function syncTaxonomies(Project $project, array $data): void
    {
        if (array_key_exists('categories', $data)) {
            $ids = collect($data['categories'] ?? [])
                ->filter(fn ($name) => filled($name))
                ->map(fn (string $name) => Category::findOrCreateByName($name)->id)
                ->unique()
                ->all();

            $project->categories()->sync($ids);
        }

        if (array_key_exists('tags', $data)) {
            $ids = collect($data['tags'] ?? [])
                ->filter(fn ($name) => filled($name))
                ->map(fn (string $name) => Tag::findOrCreateByName($name)->id)
                ->unique()
                ->all();

            $project->tags()->sync($ids);
        }
    }

    /**
     * Media is handled outside the DB transaction: file writes cannot be rolled
     * back, so we only touch them once the row is safely committed.
     */
    private function syncMedia(Project $project, array $data): void
    {
        foreach ((array) ($data['remove_gallery'] ?? []) as $mediaId) {
            $project->getMedia('gallery')
                ->firstWhere('id', (int) $mediaId)
                ?->delete();
        }

        if ($data['remove_cover'] ?? false) {
            $project->clearMediaCollection('cover');
        }

        $cover = $data['cover'] ?? null;

        if ($cover instanceof UploadedFile) {
            $project->addMedia($cover)
                ->withCustomProperties(['alt' => $data['cover_alt'] ?? $project->title])
                ->toMediaCollection('cover');
        }

        foreach ((array) ($data['gallery'] ?? []) as $file) {
            if ($file instanceof UploadedFile) {
                $project->addMedia($file)
                    ->withCustomProperties(['alt' => $project->title])
                    ->toMediaCollection('gallery');
            }
        }
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;

        while (Project::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
