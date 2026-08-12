<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Gives a fresh install something to look at. Run with:
 *   php artisan db:seed --class=PortfolioSeeder
 */
class PortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('is_admin', true)->first()
            ?? User::query()->first()
            ?? User::factory()->admin()->create([
                'name' => config('portfolio.owner.name'),
                'email' => config('portfolio.owner.email'),
            ]);

        $categories = collect(['Web App', 'Branding', 'Experiment'])
            ->map(fn (string $name) => Category::findOrCreateByName($name));

        $tags = collect(['Laravel', 'Vue', 'Inertia', 'Tailwind', 'UI'])
            ->map(fn (string $name) => Tag::findOrCreateByName($name));

        $samples = [
            [
                'title' => 'Realtime dashboard for a logistics fleet',
                'excerpt' => 'Tracking 400 vehicles with a websocket feed and a map that stays at 60fps.',
                'is_featured' => true,
            ],
            [
                'title' => 'Headless commerce storefront',
                'excerpt' => 'A storefront rebuilt around Inertia — 1.2s LCP on a mid-range phone.',
                'is_featured' => true,
            ],
            [
                'title' => 'Design system for a fintech app',
                'excerpt' => 'Tokens, 40 components and the documentation that made them stick.',
                'is_featured' => false,
            ],
        ];

        foreach ($samples as $index => $sample) {
            $project = Project::updateOrCreate(
                ['slug' => Str::slug($sample['title'])],
                [
                    'user_id' => $owner->id,
                    'title' => $sample['title'],
                    'excerpt' => $sample['excerpt'],
                    'description' => '<h2>The problem</h2><p>'.fake()->paragraph(6).'</p>'
                        .'<h2>What I built</h2><p>'.fake()->paragraph(8).'</p>'
                        .'<ul><li>'.fake()->sentence().'</li><li>'.fake()->sentence().'</li></ul>',
                    'is_featured' => $sample['is_featured'],
                    'published_at' => now()->subDays(($index + 1) * 9),
                    'order' => $index,
                    'embeds' => $index === 0
                        ? [['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'Product walkthrough']]
                        : null,
                ],
            );

            $project->categories()->sync([$categories[$index % $categories->count()]->id]);
            $project->tags()->sync($tags->random(3)->pluck('id')->all());
        }

        app(ProjectService::class)->flushCache();

        $this->command?->info('Seeded '.count($samples).' projects for '.$owner->email);
    }
}
