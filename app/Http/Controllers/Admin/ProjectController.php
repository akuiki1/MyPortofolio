<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Http\Requests\Admin\UpdateProjectRequest;
use App\Models\Category;
use App\Models\Project;
use App\Models\Tag;
use App\Services\ProjectService;
use App\Support\ProjectPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function __construct(private readonly ProjectService $projects) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        $projects = Project::query()
            ->with(['categories', 'tags', 'media'])
            ->search($search)
            ->ordered()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Project $project) => ProjectPresenter::adminRow($project));

        return Inertia::render('Admin/Projects/Index', [
            'projects' => $projects,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Projects/Create', [
            'options' => $this->taxonomyOptions(),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = $this->projects->store($request->user(), $request->payload());

        return redirect()
            ->route('admin.projects.edit', $project)
            ->with('success', __('portfolio.admin.flash.created', ['title' => $project->title]));
    }

    public function edit(Project $project): Response
    {
        $project->load(['categories', 'tags', 'media']);

        return Inertia::render('Admin/Projects/Edit', [
            'project' => ProjectPresenter::form($project),
            'options' => $this->taxonomyOptions(),
            'public_url' => route('projects.show', $project->slug),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project = $this->projects->update($project, $request->payload());

        return redirect()
            ->route('admin.projects.edit', $project)
            ->with('success', __('portfolio.admin.flash.updated', ['title' => $project->title]));
    }

    public function destroy(Project $project): RedirectResponse
    {
        $title = $project->title;

        $this->projects->destroy($project);

        return redirect()
            ->route('admin.projects.index')
            ->with('success', __('portfolio.admin.flash.deleted', ['title' => $title]));
    }

    /**
     * Reorder a project relative to its neighbour (the ↑/↓ buttons in the table).
     */
    public function move(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $this->projects->move($project, $validated['direction']);

        return back();
    }

    /**
     * @return array{categories: list<string>, tags: list<string>}
     */
    private function taxonomyOptions(): array
    {
        return [
            'categories' => Category::orderBy('name')->pluck('name')->all(),
            'tags' => Tag::orderBy('name')->pluck('name')->all(),
        ];
    }
}
