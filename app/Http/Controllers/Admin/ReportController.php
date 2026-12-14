<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function index(): View
    {
        $reports = ItemReport::query()
            ->with(['item', 'reporter'])
            ->orderByRaw('CASE WHEN reviewed_at IS NULL THEN 0 ELSE 1 END')
            ->latest('id')
            ->paginate(15);

        return view('admin.index', compact('reports'));
    }

    public function update(Request $request, ItemReport $report): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', Rule::in(['review', 'hide'])]]);
        $hide = $data['action'] === 'hide';

        DB::transaction(function () use ($report, $hide) {
            // Lock the Item before the report, in the same order as an Item deletion.
            $item = $hide && $report->item_id !== null
                ? Item::query()->lockForUpdate()->find($report->item_id)
                : null;
            $currentReport = ItemReport::query()->lockForUpdate()->findOrFail($report->id);

            if ($hide) {
                if ($item === null) {
                    throw ValidationException::withMessages(['action' => 'This Item has already been removed.']);
                }

                if ($item->hidden_at === null) {
                    $item->hidden_at = now();
                    $item->save();
                }
            }

            if ($currentReport->reviewed_at === null) {
                $currentReport->reviewed_at = now();
                $currentReport->save();
            }
        });

        return to_route('admin.index')->with('status', $hide ? 'Item hidden and report reviewed.' : 'Report reviewed.');
    }
}
