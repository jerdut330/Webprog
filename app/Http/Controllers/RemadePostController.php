<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\Item;
use App\Models\Material;
use App\Models\RemadePost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class RemadePostController extends Controller
{
    // GET /projects: the Remade gallery with filters.
    public function index(Request $request)
    {
        $filters = $request->validate([
            'material_id' => 'nullable|integer|exists:materials,id',
            'faculty_id' => 'nullable|integer|exists:faculties,id',
            'sort' => 'nullable|in:newest,oldest',
        ]);

        $projects = RemadePost::with([
            'author.faculty',
            'photos',
            'items' => fn ($items) => $items->visible()->with('material'),
        ]);

        if (isset($filters['material_id'])) {
            $projects->whereHas('items', fn ($items) => $items->visible()->where('material_id', $filters['material_id']));
        }
        if (isset($filters['faculty_id'])) {
            $projects->whereRelation('author', 'faculty_id', $filters['faculty_id']);
        }

        $direction = ($filters['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc';
        $projects = $projects->orderBy('created_at', $direction)->orderBy('id', $direction)
            ->paginate(12)->withQueryString();

        // Unfiltered first page: the newest project is shown large, the rest as cards.
        $featured = (! $filters && $projects->onFirstPage()) ? $projects->first() : null;

        return view('projects.index', [
            'projects' => $projects,
            'featured' => $featured,
            'rest' => $featured ? $projects->getCollection()->slice(1) : $projects->getCollection(),
            'materials' => Material::orderBy('name')->get(),
            'faculties' => Faculty::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    // GET /projects/create: pick from items you received.
    public function create(Request $request)
    {
        return view('projects.form', [
            'project' => new RemadePost,
            'received' => Item::visible()->receivedBy($request->user())->latest('given_at')->get(),
            'submissionKey' => Str::uuid(),
        ]);
    }

    // POST /projects: publish a Remade post.
    public function store(Request $request)
    {
        $validateData = $request->validate([
            ...$this->projectRules('required'),
            'submission_key' => 'required|uuid',
            'item_ids' => 'required|array|list|min:1',
            'item_ids.*' => 'required|integer|distinct',
        ]);

        $project = RemadePost::publish($request->user(), $validateData);

        if ($project->trashed()) {
            return redirect()->route('dashboard')->with('status', __('This project has already been deleted.'));
        }

        return redirect()->route('projects.show', $project)->with('status', __('Your Remade Post is published.'));
    }

    // GET /projects/{project}
    public function show(RemadePost $project)
    {
        $project->load([
            'author.faculty',
            'photos',
            'items' => fn ($items) => $items->visible()->with([
                'material',
                'leftovers' => fn ($leftovers) => $leftovers->visible()->latest(),
            ]),
        ]);

        return view('projects.show', [
            'project' => $project,
            'reusedKg' => $project->items->sum(fn (Item $used) => $used->reported_weight ?? $used->estimated_weight),
            'leftovers' => $project->items->flatMap->leftovers,
        ]);
    }

    // GET /projects/{project}/edit
    public function edit(RemadePost $project)
    {
        Gate::authorize('update', $project);

        $project->load([
            'items' => fn ($items) => $items->visible(),
            'photos',
        ]);

        return view('projects.form', ['project' => $project]);
    }

    // PUT /projects/{project}
    public function update(Request $request, RemadePost $project)
    {
        Gate::authorize('update', $project);

        $validateData = $request->validate($this->projectRules('sometimes'));

        $project->updatePost($validateData);

        return redirect()->route('projects.show', $project)->with('status', __('Your project is updated.'));
    }

    // DELETE /projects/{project}
    public function destroy(RemadePost $project)
    {
        Gate::authorize('delete', $project);

        $project->remove();

        return redirect()->route('dashboard')->with('status', __('Your project was deleted.'));
    }

    // Rules shared by store and update. $photos is "required" or "sometimes".
    private function projectRules(string $photos): array
    {
        return [
            'title' => 'required|string|max:150',
            'caption' => 'required|string|between:10,1000',
            'photos' => $photos.'|array|list|min:1|max:2',
            'photos.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:min_width=1,min_height=1',
        ];
    }
}
