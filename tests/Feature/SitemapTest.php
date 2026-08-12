<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_published_projects_only(): void
    {
        $published = Project::factory()->create();
        $draft = Project::factory()->draft()->create();

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');
        $response->assertSee(route('projects.show', $published->slug), false);
        $response->assertDontSee(route('projects.show', $draft->slug), false);
        $response->assertSee(route('home'), false);
    }
}
