<?php

namespace App\Http\Controllers;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Http\Requests\PublishItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Material;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'material_id' => ['nullable', 'integer', 'exists:materials,id'],
            'condition' => ['nullable', Rule::enum(ItemCondition::class)],
            'status' => ['nullable', Rule::enum(ItemStatus::class)],
            'sort' => ['nullable', 'in:newest,ending_soon'],
            'width' => ['nullable', 'decimal:0,2', 'between:0.01,10000'],
            'height' => ['nullable', 'decimal:0,2', 'between:0.01,10000'],
            'thickness' => ['nullable', 'decimal:0,2', 'between:0.01,1000'],
        ]);
        $width = $request->float('width');
        $height = $request->float('height');
        $status = $request->enum('status', ItemStatus::class) ?? ItemStatus::Available;
        $items = Item::with(['photos', 'material']);
        match ($status) {
            ItemStatus::Available => $items->available(),
            ItemStatus::Expired => $items->visible()->where(fn ($q) => $q
                ->where('status', ItemStatus::Expired)
                ->orWhere(fn ($q) => $q->where('status', ItemStatus::Available)
                    ->where('available_until', '<', today()->toDateString()))),
            default => $items->visible()->where('status', $status),
        };

        if ($request->filled('q')) {
            $term = '%'.$request->input('q').'%';
            $items->where(fn ($q) => $q->whereLike('title', $term)->orWhereLike('description', $term));
        }
        if ($request->filled('category_id')) {
            $items->whereRelation('material', 'category_id', $request->integer('category_id'));
        }
        if ($request->filled('material_id')) {
            $items->where('material_id', $request->integer('material_id'));
        }
        if ($request->filled('condition')) {
            $items->where('condition', $request->input('condition'));
        }
        if ($request->input('sort') === 'ending_soon') {
            $items->orderByRaw('available_until IS NULL')->orderBy('available_until');
        }
        if ($width || $height) {
            $items->where(fn ($query) => $query
                ->where(fn ($q) => $q->where('width', '>=', $width)->where('height', '>=', $height))
                ->orWhere(fn ($q) => $q->where('height', '>=', $width)->where('width', '>=', $height)));
        }
        if ($request->filled('thickness')) {
            $items->where('thickness', $request->float('thickness'));
        }

        return view('items.index', [
            'categories' => Category::orderBy('name')->get(),
            'materials' => Material::orderBy('name')->get(),
            'width' => $width,
            'height' => $height,
            'items' => $items->latest()->latest('id')->paginate(12)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Item $item): View
    {
        Gate::authorize('view', $item);

        $item->load([
            'receiver',
            'source' => fn ($source) => $source->visible(),
            'leftovers' => fn ($leftovers) => $leftovers->visible()->latest(),
            'remadePosts' => fn ($projects) => $projects->latest(),
        ]);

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

    public function createLeftover(Item $source): View
    {
        Gate::authorize('view', $source);
        Gate::authorize('giveAwayLeftovers', $source);

        $item = new Item($source->only(['material_id', 'width', 'height', 'thickness']));
        $item->source()->associate($source);

        return $this->form($item, $source);
    }

    private function form(Item $item, ?Item $source = null): View
    {
        return view('items.form', [
            'item' => $item,
            'source' => $source,
            'materials' => Material::with('category')->orderBy('name')
                ->when($item->source_item_id, fn ($materials) => $materials->whereKey($item->material_id))
                ->get(),
        ]);
    }

    public function store(PublishItemRequest $request, ?Item $source = null): RedirectResponse
    {
        return DB::transaction(function () use ($request, $source) {
            $owner = $this->lockPublishingOwner($request);
            $item = new Item;
            $item->owner()->associate($owner);

            if ($source?->exists) {
                $source = Item::lockForUpdate()->findOrFail($source->id);
                Gate::authorize('view', $source);
                Gate::authorize('giveAwayLeftovers', $source);
                $item->source()->associate($source);
            }

            return $this->save($request, $item);
        });
    }

    public function update(PublishItemRequest $request, Item $item): RedirectResponse
    {
        return DB::transaction(function () use ($request, $item) {
            $this->lockPublishingOwner($request);
            $locked = Item::lockForUpdate()->findOrFail($item->id);
            Gate::authorize('update', $locked);

            return $this->save($request, $locked);
        });
    }

    private function lockPublishingOwner(PublishItemRequest $request): User
    {
        // Serialize publishing and republishing with removal of the owner's pickup contact.
        $owner = User::lockForUpdate()->findOrFail($request->user()->id);
        if (! $owner->whatsapp) {
            throw ValidationException::withMessages([
                'whatsapp' => 'Add a WhatsApp number to your profile before publishing.',
            ]);
        }

        return $owner;
    }

    private function save(PublishItemRequest $request, Item $item): RedirectResponse
    {
        $item->fill($request->safe()->except('photos'));
        $item->estimated_weight = ($item->width / 100) * ($item->height / 100) * ($item->thickness / 1000)
            * $item->material->density * $item->quantity;
        $item->status = ItemStatus::Available;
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
