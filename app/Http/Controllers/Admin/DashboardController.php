<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Project;
use App\Models\Tag;
use App\Support\ProjectPresenter;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $projects = Project::query()->with(['categories', 'tags', 'media'])->ordered()->take(5)->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'projects' => Project::count(),
                'published' => Project::published()->count(),
                'drafts' => Project::whereNull('published_at')
                    ->orWhere('published_at', '>', now())
                    ->count(),
                'featured' => Project::featured()->count(),
                'categories' => Category::count(),
                'tags' => Tag::count(),
                'media_files' => Media::where('model_type', Project::class)->count(),
                'media_size' => (int) Media::where('model_type', Project::class)->sum('size'),
            ],
            'recent' => $projects->map(fn (Project $project) => ProjectPresenter::adminRow($project))->all(),
        ]);
    }
}
