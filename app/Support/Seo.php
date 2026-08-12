<?php

namespace App\Support;

use App\Models\Project;
use Illuminate\Support\Str;

/**
 * Builds the `seo` prop consumed by `<SeoHead>` in the Vue layouts.
 */
class Seo
{
    public static function make(
        string $title,
        ?string $description = null,
        ?string $image = null,
        ?string $canonical = null,
        string $type = 'website',
        array $extra = [],
    ): array {
        return array_merge([
            'title' => $title,
            'description' => Str::limit(strip_tags((string) $description), 160) ?: null,
            'og_image' => $image ?: self::defaultImage(),
            'canonical' => $canonical ?: url()->current(),
            'type' => $type,
            'site_name' => config('app.name'),
            'locale' => str_replace('-', '_', app()->getLocale()),
            'noindex' => false,
            'json_ld' => null,
        ], $extra);
    }

    public static function forProject(Project $project): array
    {
        $cover = $project->coverUrl('large');
        $canonical = route('projects.show', $project->slug);

        return self::make(
            title: $project->meta_title ?: $project->title,
            description: $project->meta_description ?: $project->excerpt,
            image: $cover,
            canonical: $canonical,
            type: 'article',
            extra: [
                'noindex' => ! $project->isPublished(),
                'published_time' => $project->published_at?->toIso8601String(),
                'modified_time' => $project->updated_at?->toIso8601String(),
                'json_ld' => self::projectJsonLd($project, $canonical, $cover),
            ],
        );
    }

    /**
     * schema.org CreativeWork — rendered as `<script type="application/ld+json">`
     * inside Inertia's `<Head>` on the project detail page.
     */
    public static function projectJsonLd(Project $project, string $canonical, ?string $cover): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'CreativeWork',
            'name' => $project->title,
            'headline' => $project->title,
            'description' => Str::limit(strip_tags((string) ($project->meta_description ?: $project->excerpt)), 200) ?: null,
            'url' => $canonical,
            'image' => $cover,
            'datePublished' => $project->published_at?->toIso8601String(),
            'dateModified' => $project->updated_at?->toIso8601String(),
            'inLanguage' => app()->getLocale(),
            'keywords' => $project->relationLoaded('tags') && $project->tags->isNotEmpty()
                ? $project->tags->pluck('name')->implode(', ')
                : null,
            'author' => [
                '@type' => 'Person',
                'name' => $project->user?->name ?: config('portfolio.owner.name'),
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('app.name'),
                'url' => config('app.url'),
            ],
        ], fn ($value) => $value !== null && $value !== '');
    }

    private static function defaultImage(): ?string
    {
        $default = config('portfolio.seo.default_og_image');

        if (blank($default)) {
            return null;
        }

        return str_starts_with($default, 'http') ? $default : url($default);
    }
}
