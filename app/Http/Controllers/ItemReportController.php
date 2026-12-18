<?php

namespace App\Http\Controllers;

use App\Enums\ItemReportReason;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ItemReportController extends Controller
{
    // POST /items/{item}/reports: a student flags an item for the admin.
    public function store(Request $request, Item $item)
    {
        Gate::authorize('view', $item);

        $validateData = $request->validateWithBag('itemReport', [
            'reason' => ['required', Rule::enum(ItemReportReason::class)],
            'description' => 'nullable|string|max:1000',
        ]);

        $item->report($request->user(), $validateData);

        return redirect()->route('items.show', $item)->with('status', __('Item Report submitted.'));
    }
}
