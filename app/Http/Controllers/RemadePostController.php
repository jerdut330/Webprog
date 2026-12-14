<?php

namespace App\Http\Controllers;

use App\Actions\OrderedPhotos;
use App\Models\Faculty;
use App\Models\Item;
use App\Models\Material;
use App\Models\RemadePost;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RemadePostController extends Controller
{
    private const PUBLISH_POINTS = 15;

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'material_id' => ['nullable', 'integer', 'exists:materials,id'],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id'],
            'sort' => ['nullable', 'in:newest,oldest'],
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

        return view('projects.index', [
            'projects' => $projects->orderBy('created_at', $direction)->orderBy('id', $direction)
                ->paginate(12)->withQueryString(),
            'materials' => Material::orderBy('name')->get(),
            'faculties' => Faculty::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        return view('projects.form', [
            'project' => new RemadePost,
            'received' => Item::visible()->receivedBy($request->user())->latest('given_at')->get(),
            'submissionKey' => Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...$this->projectRules('required'),
            'submission_key' => ['required', 'uuid'],
            'item_ids' => ['required', 'array', 'list', 'min:1'],
            'item_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $author = $request->user();
        $project = OrderedPhotos::transaction('projects', function (OrderedPhotos $photos) use ($author, $data) {
            User::lockForUpdate()->findOrFail($author->id);

            $previous = RemadePost::withTrashed()->whereBelongsTo($author, 'author')
                ->where('submission_key', $data['submission_key'])->first();
            if ($previous) {
                return $previous;
            }

            $items = Item::visible()->receivedBy($author)->whereKey($data['item_ids'])->lockForUpdate()->get();
            if ($items->count() !== count($data['item_ids'])) {
                throw ValidationException::withMessages([
                    'item_ids' => 'Choose only items you received through a verified handover.',
                ]);
            }

            $project = new RemadePost($data);
            $project->author()->associate($author);
            $project->save();
            $project->items()->attach($items->modelKeys());
            $photos->replace($project->photos(), $data['photos']);

            $author->pointEntries()->create([
                'reason' => 'remade_published',
                'points' => self::PUBLISH_POINTS,
                'remade_post_id' => $project->id,
            ]);

            return $project;
        });

        if ($project->trashed()) {
            return redirect()->route('dashboard')->with('status', 'This project has already been deleted.');
        }

        return redirect()->route('projects.show', $project)->with('status', 'Your Remade Post is published.');
    }

    public function show(RemadePost $project): View
    {
        $project->load([
            'author.faculty',
            'photos',
            'items' => fn ($items) => $items->visible()->with([
                'material',
                'leftovers' => fn ($leftovers) => $leftovers->visible()->latest(),
            ]),
        ]);

        return view('projects.show', compact('project'));
    }

    public function edit(RemadePost $project): View
    {
        Gate::authorize('update', $project);

        $project->load([
            'items' => fn ($items) => $items->visible(),
            'photos',
        ]);

        return view('projects.form', compact('project'));
    }

    public function update(Request $request, RemadePost $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $data = $request->validate($this->projectRules('sometimes'));

        OrderedPhotos::transaction('projects', function (OrderedPhotos $photos) use ($project, $data) {
            $locked = RemadePost::lockForUpdate()->findOrFail($project->id);
            $locked->update($data);

            if (isset($data['photos'])) {
                $photos->replace($locked->photos(), $data['photos']);
            }
        });

        return redirect()->route('projects.show', $project)->with('status', 'Your project is updated.');
    }

    public function destroy(RemadePost $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        DB::transaction(function () use ($project) {
            $locked = RemadePost::lockForUpdate()->findOrFail($project->id);
            $locked->author->pointEntries()->create([
                'reason' => 'remade_deleted',
                'points' => -self::PUBLISH_POINTS,
                'remade_post_id' => $locked->id,
            ]);
            OrderedPhotos::remove($locked->photos());
            $locked->items()->detach();
            $locked->delete();
        });

        return redirect()->route('dashboard')->with('status', 'Your project was deleted.');
    }

    private function projectRules(string $photos): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'caption' => ['required', 'string', 'between:10,1000'],
            'photos' => [$photos, 'array', 'list', 'min:1', 'max:5'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=1,min_height=1'],
        ];
    }
}
