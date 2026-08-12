<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\ProjectService;
use App\Support\ProjectPresenter;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public side of the portfolio. Admin CRUD lives in Admin\ProjectController so the
 * two never share a middleware stack or a cache strategy.
 */
class ProjectController extends Controller
{
    public function __construct(private readonly ProjectService $projects) {}

    public function index(Request $request): Response
    {
        $filters = [
            'category' => $request->string('category')->trim()->value() ?: null,
            'search' => $request->string('search')->trim()->value() ?: null,
        ];

        $payload = $this->projects->publicIndex($filters);

        return Inertia::render('Public/Home', [
            ...$payload,
            'filters' => $filters,
            'seo' => Seo::make(
                title: __('portfolio.home.meta_title', ['name' => config('portfolio.owner.name')]),
                description: config('portfolio.seo.default_description'),
                canonical: route('home'),
            ),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $project = Project::where('slug', $slug)->firstOrFail();

        if (! $project->isPublished()) {
            // Drafts are previewable by the owner, but never cached and never indexed.
            abort_unless((bool) $request->user()?->isAdmin(), 404);

            $payload = [
                'project' => ProjectPresenter::detail($project->load(['categories', 'tags', 'media', 'user'])),
                'related' => [],
                'is_preview' => true,
            ];
        } else {
            $payload = [...$this->projects->publicShow($project), 'is_preview' => false];
        }

        return Inertia::render('Public/Show', [
            ...$payload,
            'seo' => Seo::forProject($project),
        ]);
    }
}
