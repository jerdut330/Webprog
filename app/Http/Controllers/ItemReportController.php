<?php

namespace App\Http\Controllers;

use App\Enums\ItemReportReason;
use App\Models\Item;
use App\Models\ItemReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ItemReportController extends Controller
{
    public function store(Request $request, Item $item): RedirectResponse
    {
        Gate::authorize('view', $item);

        $data = $request->validateWithBag('itemReport', [
            'reason' => ['required', Rule::enum(ItemReportReason::class)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $item, $data) {
            $currentItem = Item::query()->lockForUpdate()->findOrFail($item->id);
            Gate::authorize('view', $currentItem);

            ItemReport::create($data + [
                'item_id' => $currentItem->id,
                'reporter_id' => $request->user()->id,
                'item_title' => $currentItem->title,
            ]);
        });

        return to_route('items.show', $item)->with('status', 'Item Report submitted.');
    }
}
