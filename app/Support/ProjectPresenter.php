<?php

namespace App\Support;

use App\Models\Project;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Shapes Eloquent models into the plain arrays Inertia sends to Vue.
 *
 * Deliberately not an API Resource: `JsonResource` wraps its payload in a `data`
 * key when Inertia resolves it as a Responsable, which would leak into every prop.
 */
class ProjectPresenter
{
    /** Card payload for listings (home page, related projects). */
    public static function card(Project $project): array
    {
        return [
            'id' => $project->id,
            'title' => $project->title,
            'slug' => $project->slug,
            'excerpt' => $project->excerpt,
            'is_featured' => $project->is_featured,
            'published_at' => $project->published_at?->toIso8601String(),
            'published_label' => $project->published_at?->translatedFormat('M Y'),
            'url' => route('projects.show', $project->slug),
            'cover' => self::image($project->getFirstMedia('cover'), $project),
            'categories' => $project->relationLoaded('categories')
                ? $project->categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug])->values()->all()
                : [],
            'tags' => $project->relationLoaded('tags')
                ? $project->tags->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'slug' => $t->slug])->values()->all()
                : [],
        ];
    }

    /** Full payload for the public detail page. */
    public static function detail(Project $project): array
    {
        return [
            ...self::card($project),
            'description' => $project->description,
            'gallery' => $project->getMedia('gallery')
                ->map(fn (Media $media) => self::image($media, $project))
                ->values()
                ->all(),
            'embeds' => MediaEmbed::resolveMany($project->embeds),
            'author' => $project->relationLoaded('user') && $project->user
                ? ['name' => $project->user->name]
                : null,
            'updated_at' => $project->updated_at?->toIso8601String(),
        ];
    }

    /** Row payload for the admin table. */
    public static function adminRow(Project $project): array
    {
        return [
            'id' => $project->id,
            'title' => $project->title,
            'slug' => $project->slug,
            'is_featured' => $project->is_featured,
            'is_published' => $project->isPublished(),
            'published_at' => $project->published_at?->toIso8601String(),
            'published_label' => $project->published_at?->translatedFormat('d M Y'),
            'order' => $project->order,
            'cover' => self::image($project->getFirstMedia('cover'), $project),
            'categories' => $project->categories->pluck('name')->all(),
            'tags' => $project->tags->pluck('name')->all(),
            'public_url' => route('projects.show', $project->slug),
            'edit_url' => route('admin.projects.edit', $project->id),
        ];
    }

    /** Payload for the admin edit form. */
    public static function form(Project $project): array
    {
        return [
            'id' => $project->id,
            'title' => $project->title,
            'slug' => $project->slug,
            'excerpt' => $project->excerpt,
            'description' => $project->description,
            'meta_title' => $project->meta_title,
            'meta_description' => $project->meta_description,
            'is_featured' => $project->is_featured,
            'published_at' => $project->published_at?->format('Y-m-d\TH:i'),
            'order' => $project->order,
            'embeds' => collect($project->embeds ?? [])
                ->map(fn ($embed) => is_array($embed)
                    ? ['url' => $embed['url'] ?? '', 'title' => $embed['title'] ?? '']
                    : ['url' => (string) $embed, 'title' => ''])
                ->values()
                ->all(),
            'categories' => $project->categories->pluck('name')->all(),
            'tags' => $project->tags->pluck('name')->all(),
            'cover' => self::image($project->getFirstMedia('cover'), $project),
            'gallery' => $project->getMedia('gallery')
                ->map(fn (Media $media) => self::image($media, $project))
                ->values()
                ->all(),
        ];
    }

    /**
     * A single image in every size the front-end may ask for. `<PortfolioImage>`
     * picks one of `urls` by name and uses `srcset` for responsive delivery.
     */
    public static function image(?Media $media, ?Project $project = null): ?array
    {
        if (! $media) {
            return self::fallbackImage($project);
        }

        $url = fn (string $conversion) => $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();

        $urls = [
            'thumb' => $url('thumb'),
            'medium' => $url('medium'),
            'large' => $url('large'),
            'original' => $media->getUrl(),
        ];

        return [
            'id' => $media->id,
            'name' => $media->name,
            'alt' => $media->getCustomProperty('alt') ?: $media->name,
            'urls' => $urls,
            'srcset' => implode(', ', array_filter([
                $urls['thumb'] ? $urls['thumb'].' 640w' : null,
                $urls['medium'] ? $urls['medium'].' 1024w' : null,
                $urls['large'] ? $urls['large'].' 1920w' : null,
            ])),
            'width' => (int) $media->getCustomProperty('width', 0) ?: null,
            'height' => (int) $media->getCustomProperty('height', 0) ?: null,
            'size' => $media->size,
        ];
    }

    /**
     * No uploaded media: fall back to the plain `cover_image` column so seeded or
     * externally hosted covers still render.
     */
    private static function fallbackImage(?Project $project): ?array
    {
        if (! $project || blank($project->cover_image)) {
            return null;
        }

        $url = str_starts_with($project->cover_image, 'http')
            ? $project->cover_image
            : Storage::disk('public')->url($project->cover_image);

        return [
            'id' => null,
            'name' => $project->title,
            'alt' => $project->title,
            'urls' => ['thumb' => $url, 'medium' => $url, 'large' => $url, 'original' => $url],
            'srcset' => null,
            'width' => null,
            'height' => null,
            'size' => null,
        ];
    }
}
