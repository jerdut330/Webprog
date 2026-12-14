<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\Item;
use App\Models\Material;
use App\Models\RemadePost;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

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
        $paths = [];
        try {
            $project = DB::transaction(function () use ($author, $data, &$paths) {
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
                $this->savePhotos($project, $data['photos'], $paths);

                $author->pointEntries()->create([
                    'reason' => 'remade_published',
                    'points' => self::PUBLISH_POINTS,
                    'remade_post_id' => $project->id,
                ]);

                return $project;
            });
        } catch (Throwable $error) {
            Storage::disk('public')->delete($paths);

            throw $error;
        }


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

        $paths = [];
        try {
            DB::transaction(function () use ($project, $data, &$paths) {
                $locked = RemadePost::lockForUpdate()->findOrFail($project->id);
                $locked->update($data);

                if (isset($data['photos'])) {
                    $this->removePhotos($locked);
                    $this->savePhotos($locked, $data['photos'], $paths);
                }
            });
        } catch (Throwable $error) {
            Storage::disk('public')->delete($paths);

            throw $error;
        }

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
            $this->removePhotos($locked);
            $locked->items()->detach();
            $locked->delete();
        });

        return redirect()->route('dashboard')->with('status', 'Your project was deleted.');
    }

    private function removePhotos(RemadePost $project): void
    {
        $paths = $project->photos()->pluck('path')->all();
        $project->photos()->delete();
        DB::afterCommit(fn () => Storage::disk('public')->delete($paths));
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

    private function savePhotos(RemadePost $project, array $photos, array &$paths): void
    {
        foreach ($photos as $position => $photo) {
            $path = $photo->store('projects', 'public');
            if (! $path) {
                throw ValidationException::withMessages(['photos' => 'Unable to save the photos. Please try again.']);
            }
            $paths[] = $path;
            $project->photos()->create(compact('path', 'position'));
        }
    }
}
