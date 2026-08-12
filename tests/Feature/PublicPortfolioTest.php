<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PublicPortfolioTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_published_projects_only(): void
    {
        $published = Project::factory()->create(['title' => 'Shipped']);
        Project::factory()->draft()->create(['title' => 'Not ready']);
        Project::factory()->scheduled()->create(['title' => 'Next week']);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/Home')
                ->has('projects', 1)
                ->where('projects.0.title', $published->title)
                ->has('seo.title')
            );
    }

    public function test_home_page_can_be_filtered_by_category(): void
    {
        $category = Category::factory()->create(['slug' => 'web-app']);
        $matching = Project::factory()->create();
        $matching->categories()->attach($category);
        Project::factory()->create();

        $this->get('/?category=web-app')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('projects', 1)
                ->where('projects.0.slug', $matching->slug)
            );
    }

    public function test_project_page_renders_with_schema_markup(): void
    {
        $project = Project::factory()->withEmbeds()->create();

        $this->get("/projects/{$project->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/Show')
                ->where('project.slug', $project->slug)
                ->where('seo.json_ld.@type', 'CreativeWork')
                ->where('project.embeds.0.provider', 'youtube')
                ->where('is_preview', false)
            );
    }

    public function test_a_scheduled_project_appears_once_its_publish_time_passes(): void
    {
        Project::factory()->create(['title' => 'Already out']);
        $scheduled = Project::factory()->create([
            'title' => 'Goes live soon',
            'published_at' => now()->addMinutes(5),
        ]);

        // Warms the cache while the project is still in the future.
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->has('projects', 1));

        $this->travel(6)->minutes();

        // Nothing was written in between — only the clock moved.
        $this->get('/')
            ->assertInertia(fn (AssertableInertia $page) => $page->has('projects', 2));

        $this->get("/projects/{$scheduled->slug}")->assertOk();
    }

    public function test_draft_projects_are_hidden_from_visitors(): void
    {
        $draft = Project::factory()->draft()->create();

        $this->get("/projects/{$draft->slug}")->assertNotFound();
    }

    public function test_admins_can_preview_a_draft(): void
    {
        $admin = User::factory()->admin()->create();
        $draft = Project::factory()->draft()->create();

        $this->actingAs($admin)
            ->get("/projects/{$draft->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('is_preview', true)
                ->where('seo.noindex', true)
            );
    }

    public function test_shared_props_carry_the_translation_dictionary(): void
    {
        // Keys are flattened to "file.key", so assert on the payload, not a path.
        $response = $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('locale', 'en')
            ->has('translations')
        );

        $translations = $response->viewData('page')['props']['translations'];

        $this->assertSame('Selected work', $translations['portfolio.home.title']);
    }

    public function test_locale_can_be_switched(): void
    {
        $this->from('/')->get('/lang/id')->assertRedirect('/');

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('locale', 'id')
        );
    }

    public function test_unknown_locale_is_rejected(): void
    {
        $this->from('/')->get('/lang/fr')->assertNotFound();
    }
}
