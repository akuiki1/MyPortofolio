<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_it_keeps_allowed_formatting(): void
    {
        $html = '<p>Hello <strong>world</strong> and <em>friends</em></p><ul><li>one</li></ul>';

        $this->assertSame($html, HtmlSanitizer::clean($html));
    }

    public function test_it_removes_scripts_entirely(): void
    {
        $clean = HtmlSanitizer::clean('<p>Safe</p><script>alert(1)</script>');

        $this->assertSame('<p>Safe</p>', $clean);
    }

    public function test_it_strips_event_handlers(): void
    {
        $clean = HtmlSanitizer::clean('<p onmouseover="steal()">Text</p>');

        $this->assertSame('<p>Text</p>', $clean);
    }

    public function test_it_drops_javascript_urls_but_keeps_the_link_text(): void
    {
        $clean = HtmlSanitizer::clean('<a href="javascript:alert(1)">Click</a>');

        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('Click', $clean);
    }

    public function test_it_unwraps_unknown_tags_but_keeps_their_content(): void
    {
        $clean = HtmlSanitizer::clean('<div class="x"><p>Kept</p></div>');

        $this->assertSame('<p>Kept</p>', $clean);
    }

    public function test_it_forces_rel_on_new_tab_links(): void
    {
        $clean = HtmlSanitizer::clean('<a href="https://example.com" target="_blank">Go</a>');

        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
    }

    public function test_it_returns_null_for_empty_input(): void
    {
        $this->assertNull(HtmlSanitizer::clean(null));
        $this->assertNull(HtmlSanitizer::clean('   '));
    }
}
