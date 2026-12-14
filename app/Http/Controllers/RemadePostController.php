<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\RemadePost;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RemadePostController extends Controller
{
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

                $previous = RemadePost::whereBelongsTo($author, 'author')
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
                    'points' => 15,
                    'remade_post_id' => $project->id,
                ]);

                return $project;
            });
        } catch (Throwable $error) {
            Storage::disk('public')->delete($paths);

            throw $error;
        }

        return redirect()->route('projects.show', $project)->with('status', 'Your Remade Post is published.');
    }

    public function show(RemadePost $project): View
    {
        $project->load([
            'author.faculty',
            'photos',
            'items' => fn ($items) => $items->visible()->with('material'),
        ]);

        return view('projects.show', compact('project'));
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
