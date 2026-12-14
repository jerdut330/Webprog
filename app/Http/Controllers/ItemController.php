<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublishItemRequest;
use App\Models\Item;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(): View
    {
        return view('items.index', [
            'items' => Item::available()->with(['photos', 'material'])->latest()->latest('id')->paginate(12),
        ]);
    }

    public function show(Item $item): View
    {
        Gate::authorize('view', $item);

        return view('items.show', compact('item'));
    }

    public function create(): View
    {
        Gate::authorize('create', Item::class);

        return $this->form(new Item);
    }

    public function edit(Item $item): View
    {
        Gate::authorize('update', $item);

        return $this->form($item);
    }

    private function form(Item $item): View
    {
        return view('items.form', [
            'item' => $item,
            'materials' => Material::with('category')->orderBy('name')->get(),
        ]);
    }

    public function store(PublishItemRequest $request): RedirectResponse
    {
        $item = new Item;
        $item->owner()->associate($request->user());

        return DB::transaction(fn () => $this->save($request, $item));
    }

    public function update(PublishItemRequest $request, Item $item): RedirectResponse
    {
        return DB::transaction(function () use ($request, $item) {
            $locked = Item::lockForUpdate()->findOrFail($item->id);
            Gate::authorize('update', $locked);

            return $this->save($request, $locked);
        });
    }

    private function save(PublishItemRequest $request, Item $item): RedirectResponse
    {
        $item->fill($request->safe()->except('photos'));
        $item->estimated_weight = ($item->width / 100) * ($item->height / 100) * ($item->thickness / 1000)
            * $item->material->density * $item->quantity;
        $item->save();

        if ($request->hasFile('photos')) {
            $this->removePhotos($item);
            foreach ($request->file('photos') as $position => $file) {
                $path = $file->store('items', 'public');
                if (! $path) {
                    throw ValidationException::withMessages(['photos' => 'Unable to save the photos. Please try again.']);
                }
                $item->photos()->create(compact('path', 'position'));
            }
        }

        return redirect()->route('items.show', $item)->with('status', 'Your item is now available.');
    }

    private function removePhotos(Item $item): void
    {
        $paths = $item->photos()->pluck('path')->all();
        if ($paths) {
            $item->photos()->delete();
            DB::afterCommit(fn () => Storage::disk('public')->delete($paths));
        }
    }

    public function destroy(Item $item): RedirectResponse
    {
        DB::transaction(function () use ($item) {
            $locked = Item::lockForUpdate()->findOrFail($item->id);
            Gate::authorize('delete', $locked);
            $this->removePhotos($locked);
            $locked->delete();
        });

        return redirect()->route('items.index')->with('status', 'Your item has been removed.');
    }
}
