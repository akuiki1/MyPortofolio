<?php

namespace App\Support;

/**
 * Turns a pasted URL (YouTube / Vimeo / Figma / CodePen) into the data the
 * `<MediaEmbed>` Vue component needs. Resolved server-side so the same rules apply
 * to the admin preview, the public page and any future feed.
 */
class MediaEmbed
{
    /**
     * @return array{provider: string, url: string, embed_url: ?string, title: ?string, aspect: string}|null
     */
    public static function resolve(?string $url, ?string $title = null): ?array
    {
        $url = trim((string) $url);

        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host);

        [$provider, $embedUrl, $aspect] = match (true) {
            in_array($host, ['youtube.com', 'm.youtube.com', 'youtu.be'], true) => [
                'youtube', self::youtube($url), '16/9',
            ],
            in_array($host, ['vimeo.com', 'player.vimeo.com'], true) => [
                'vimeo', self::vimeo($url), '16/9',
            ],
            in_array($host, ['figma.com'], true) => [
                'figma', 'https://www.figma.com/embed?embed_host=share&url='.urlencode($url), '4/3',
            ],
            in_array($host, ['codepen.io'], true) => [
                'codepen', self::codepen($url), '4/3',
            ],
            default => ['link', null, '16/9'],
        };

        return [
            'provider' => $provider,
            'url' => $url,
            'embed_url' => $embedUrl,
            'title' => $title ?: null,
            'aspect' => $aspect,
        ];
    }

    /**
     * @param  iterable<int, array{url?: string, title?: string}|string>  $embeds
     * @return list<array<string, mixed>>
     */
    public static function resolveMany(?iterable $embeds): array
    {
        $resolved = [];

        foreach ($embeds ?? [] as $embed) {
            $url = is_array($embed) ? ($embed['url'] ?? null) : $embed;
            $title = is_array($embed) ? ($embed['title'] ?? null) : null;

            if ($item = self::resolve($url, $title)) {
                $resolved[] = $item;
            }
        }

        return $resolved;
    }

    private static function youtube(string $url): ?string
    {
        preg_match(
            '#(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([\w-]{11})#i',
            $url,
            $matches
        );

        return isset($matches[1])
            ? "https://www.youtube-nocookie.com/embed/{$matches[1]}"
            : null;
    }

    private static function vimeo(string $url): ?string
    {
        preg_match('#vimeo\.com/(?:video/)?(\d+)#i', $url, $matches);

        return isset($matches[1])
            ? "https://player.vimeo.com/video/{$matches[1]}"
            : null;
    }

    private static function codepen(string $url): ?string
    {
        // Owner segment can be "user" or "team/team-name", hence the lazy capture.
        preg_match('#codepen\.io/(.+?)/(?:pen|full|details|debug)/([\w-]+)#i', $url, $matches);

        return isset($matches[2])
            ? "https://codepen.io/{$matches[1]}/embed/{$matches[2]}?default-tab=result"
            : null;
    }
}
