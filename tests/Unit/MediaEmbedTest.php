<?php

namespace Tests\Unit;

use App\Support\MediaEmbed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MediaEmbedTest extends TestCase
{
    public static function providerUrls(): array
    {
        return [
            'youtube watch' => [
                'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'youtube',
                'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            ],
            'youtube short link' => [
                'https://youtu.be/dQw4w9WgXcQ',
                'youtube',
                'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            ],
            'vimeo' => [
                'https://vimeo.com/76979871',
                'vimeo',
                'https://player.vimeo.com/video/76979871',
            ],
            'codepen' => [
                'https://codepen.io/ivan/pen/PNaGbb',
                'codepen',
                'https://codepen.io/ivan/embed/PNaGbb?default-tab=result',
            ],
            'codepen team' => [
                'https://codepen.io/team/codepen/pen/PNaGbb',
                'codepen',
                'https://codepen.io/team/codepen/embed/PNaGbb?default-tab=result',
            ],
        ];
    }

    #[DataProvider('providerUrls')]
    public function test_it_resolves_known_providers(string $url, string $provider, string $embedUrl): void
    {
        $resolved = MediaEmbed::resolve($url);

        $this->assertSame($provider, $resolved['provider']);
        $this->assertSame($embedUrl, $resolved['embed_url']);
    }

    public function test_figma_urls_are_wrapped_in_the_embed_host(): void
    {
        $resolved = MediaEmbed::resolve('https://www.figma.com/file/abc/Design');

        $this->assertSame('figma', $resolved['provider']);
        $this->assertStringStartsWith('https://www.figma.com/embed?embed_host=share', $resolved['embed_url']);
    }

    public function test_unknown_hosts_degrade_to_a_plain_link(): void
    {
        $resolved = MediaEmbed::resolve('https://example.com/case-study');

        $this->assertSame('link', $resolved['provider']);
        $this->assertNull($resolved['embed_url']);
    }

    public function test_invalid_input_is_dropped(): void
    {
        $this->assertNull(MediaEmbed::resolve(null));
        $this->assertNull(MediaEmbed::resolve('not a url'));
        $this->assertSame([], MediaEmbed::resolveMany([['url' => ''], ['url' => 'nope']]));
    }
}
