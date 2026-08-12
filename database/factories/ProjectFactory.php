<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(4), '.');

        return [
            'user_id' => User::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'excerpt' => fake()->sentence(14),
            'description' => '<p>'.implode('</p><p>', fake()->paragraphs(3)).'</p>',
            'cover_image' => null,
            'embeds' => null,
            'meta_title' => null,
            'meta_description' => null,
            'is_featured' => false,
            'published_at' => now()->subDays(fake()->numberBetween(1, 200)),
            'order' => fake()->numberBetween(0, 50),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['published_at' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(fn () => ['published_at' => now()->addWeek()]);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }

    public function withEmbeds(): static
    {
        return $this->state(fn () => [
            'embeds' => [
                ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'Walkthrough'],
            ],
        ]);
    }
}
