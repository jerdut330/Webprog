<?php

namespace App\Http\Controllers;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Http\Requests\PublishItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    // GET /items: the browse page with search, filters and the Size Finder.
    public function index(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:150',
            'category_id' => 'nullable|integer|exists:categories,id',
            'material_id' => 'nullable|integer|exists:materials,id',
            'condition' => ['nullable', Rule::enum(ItemCondition::class)],
            'status' => ['nullable', Rule::enum(ItemStatus::class)],
            'sort' => 'nullable|in:newest,ending_soon',
            'width' => 'nullable|decimal:0,2|between:0.01,10000',
            'height' => 'nullable|decimal:0,2|between:0.01,10000',
            'thickness' => 'nullable|decimal:0,2|between:0.01,1000',
        ]);

        $status = $request->enum('status', ItemStatus::class) ?? ItemStatus::Available;

        $items = Item::with(['photos', 'material.category'])
            ->filter($request, $status)
            ->latest()->latest('id')
            ->paginate(12)->withQueryString();

        return view('items.index', [
            'items' => $items,
            'status' => $status,
            'width' => $request->float('width'),
            'height' => $request->float('height'),
            'categories' => Category::orderBy('name')->get(),
            'materials' => Material::orderBy('name')->get(),
        ]);
    }

    // GET /items/{item}: one item with its leftovers and Remade posts.
    public function show(Item $item)
    {
        Gate::authorize('view', $item);

        $item->load([
            'receiver',
            'source' => fn ($source) => $source->visible(),
            'leftovers' => fn ($leftovers) => $leftovers->visible()->latest(),
            'remadePosts' => fn ($projects) => $projects->latest(),
        ]);

        // Open requests on this item: the owner sees all of them, a requester only their own.
        $viewer = auth()->user();
        $activeRequests = $viewer
            ? $item->requests()->active()->with('requester')
                ->when($viewer->id !== $item->owner_id, fn ($requests) => $requests->whereBelongsTo($viewer, 'requester'))
                ->get()
            : collect();

        return view('items.show', ['item' => $item, 'activeRequests' => $activeRequests]);
    }

    // GET /items/create: empty form.
    public function create()
    {
        Gate::authorize('create', Item::class);

        return $this->form(new Item);
    }

    // GET /items/{item}/edit: form filled with the item.
    public function edit(Item $item)
    {
        Gate::authorize('update', $item);

        return $this->form($item);
    }

    // GET /items/{source}/leftovers/create: form for a leftover piece of an item you received.
    public function createLeftover(Item $source)
    {
        Gate::authorize('view', $source);
        Gate::authorize('giveAwayLeftovers', $source);

        $item = new Item($source->only(['material_id', 'width', 'height', 'thickness']));
        $item->source()->associate($source);

        return $this->form($item, $source);
    }

    // POST /items (or /items/{source}/leftovers): validation happens in PublishItemRequest.
    public function store(PublishItemRequest $request, ?Item $source = null)
    {
        $item = Item::publish(
            $request->user(),
            $request->safe()->except('photos'),
            $request->file('photos', []),
            $source,
        );

        return redirect()->route('items.show', $item)->with('status', __('Your item is now available.'));
    }

    // PUT /items/{item}
    public function update(PublishItemRequest $request, Item $item)
    {
        $item->updateListing(
            $request->user(),
            $request->safe()->except('photos'),
            $request->file('photos', []),
        );

        return redirect()->route('items.show', $item)->with('status', __('Your item has been updated.'));
    }

    // DELETE /items/{item}
    public function destroy(Item $item)
    {
        Gate::authorize('delete', $item);

        $item->remove();

        return redirect()->route('items.index')->with('status', __('Your item has been removed.'));
    }

    private function form(Item $item, ?Item $source = null)
    {
        $materials = Material::with('category')->orderBy('name');
        if ($item->source_item_id) {
            // A leftover keeps the material of the item it came from.
            $materials->whereKey($item->material_id);
        }

        return view('items.form', [
            'item' => $item,
            'source' => $source,
            'materials' => $materials->get(),
        ]);
    }
}
