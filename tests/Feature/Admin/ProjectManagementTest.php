<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_create_a_project_with_taxonomies_and_embeds(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/admin/projects', [
            'title' => 'Realtime Fleet Dashboard',
            'excerpt' => 'Tracking 400 vehicles without dropping frames.',
            'description' => '<p>Long form case study.</p>',
            'published_at' => now()->subDay()->format('Y-m-d\TH:i'),
            'is_featured' => true,
            'categories' => ['Web App'],
            'tags' => ['Vue', 'Laravel'],
            'embeds' => [
                ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'Demo'],
            ],
        ]);

        $project = Project::firstWhere('title', 'Realtime Fleet Dashboard');

        $this->assertNotNull($project);
        $response->assertRedirect(route('admin.projects.edit', $project));

        $this->assertSame('realtime-fleet-dashboard', $project->slug);
        $this->assertTrue($project->is_featured);
        $this->assertSame($admin->id, $project->user_id);
        $this->assertSame(['Web App'], $project->categories->pluck('name')->all());
        $this->assertEqualsCanonicalizing(['Vue', 'Laravel'], $project->tags->pluck('name')->all());
        $this->assertSame(
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            $project->embeds[0]['url']
        );
    }

    public function test_slugs_stay_unique(): void
    {
        $admin = $this->admin();
        Project::factory()->create(['slug' => 'duplicate-me', 'user_id' => $admin->id]);

        $this->actingAs($admin)->post('/admin/projects', ['title' => 'Duplicate me']);

        $this->assertDatabaseHas('projects', ['slug' => 'duplicate-me-2']);
    }

    public function test_description_html_is_sanitised_on_save(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/projects', [
            'title' => 'Sanitised',
            'description' => '<p onclick="steal()">Safe</p><script>alert(1)</script>',
        ]);

        $description = Project::firstWhere('title', 'Sanitised')->description;

        $this->assertStringNotContainsString('<script', $description);
        $this->assertStringNotContainsString('onclick', $description);
        $this->assertStringContainsString('Safe', $description);
    }

    public function test_cover_and_gallery_uploads_are_stored_as_media(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/projects', [
            'title' => 'With images',
            'cover' => UploadedFile::fake()->image('cover.jpg', 1200, 800),
            'gallery' => [
                UploadedFile::fake()->image('one.jpg', 800, 600),
                UploadedFile::fake()->image('two.jpg', 800, 600),
            ],
        ]);

        $project = Project::firstWhere('title', 'With images');

        $this->assertCount(1, $project->getMedia('cover'));
        $this->assertCount(2, $project->getMedia('gallery'));
    }

    public function test_admin_can_update_a_project(): void
    {
        $admin = $this->admin();
        $project = Project::factory()->create(['user_id' => $admin->id, 'title' => 'Old title']);
        $project->tags()->attach(Tag::factory()->create()->id);

        $this->actingAs($admin)->put("/admin/projects/{$project->id}", [
            'title' => 'New title',
            'slug' => $project->slug,
            'excerpt' => 'Updated excerpt',
            'tags' => [],
            'categories' => ['Branding'],
        ])->assertRedirect(route('admin.projects.edit', $project));

        $project->refresh();

        $this->assertSame('New title', $project->title);
        $this->assertSame('Updated excerpt', $project->excerpt);
        // An emptied selector must actually clear the relation.
        $this->assertCount(0, $project->tags);
        $this->assertSame(['Branding'], $project->categories->pluck('name')->all());
    }

    public function test_admin_can_delete_a_project(): void
    {
        $admin = $this->admin();
        $project = Project::factory()->create(['user_id' => $admin->id]);

        $this->actingAs($admin)
            ->delete("/admin/projects/{$project->id}")
            ->assertRedirect(route('admin.projects.index'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_projects_can_be_reordered(): void
    {
        $admin = $this->admin();
        $first = Project::factory()->create(['user_id' => $admin->id, 'order' => 0]);
        $second = Project::factory()->create(['user_id' => $admin->id, 'order' => 1]);

        $this->actingAs($admin)->post("/admin/projects/{$second->id}/move", ['direction' => 'up']);

        $this->assertSame(1, $first->fresh()->order);
        $this->assertSame(0, $second->fresh()->order);
    }

    public function test_validation_rejects_an_empty_title(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from('/admin/projects/create')
            ->post('/admin/projects', ['title' => ''])
            ->assertSessionHasErrors('title');
    }

    public function test_non_admins_cannot_create_projects(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/admin/projects', ['title' => 'Nope'])
            ->assertForbidden();

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_category_names_are_reused_rather_than_duplicated(): void
    {
        $admin = $this->admin();
        Category::findOrCreateByName('Web App');

        $this->actingAs($admin)->post('/admin/projects', [
            'title' => 'Reuse the category',
            'categories' => ['web app'],
        ]);

        $this->assertDatabaseCount('categories', 1);
    }
}
