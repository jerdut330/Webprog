<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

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

        $archivedPhotos = [];
        try {
            DB::transaction(function () use ($report, $hide, &$archivedPhotos) {
                // Lock the Item before the report, in the same order as an Item deletion.
                $item = $hide && $report->item_id !== null
                    ? Item::query()->lockForUpdate()->find($report->item_id)
                    : null;
                $currentReport = ItemReport::query()->lockForUpdate()->findOrFail($report->id);

                if ($hide) {
                    if ($item === null) {
                        throw ValidationException::withMessages(['action' => 'This Item has already been removed.']);
                    }

                    $this->archivePhotos($item, $archivedPhotos);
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
        } catch (Throwable $error) {
            if ($archivedPhotos !== []) {
                $this->restorePhotos($report->item_id, $archivedPhotos);
            }

            throw $error;
        }

        return to_route('admin.index')->with('status', $hide ? 'Item hidden and report reviewed.' : 'Report reviewed.');
    }

    private function archivePhotos(Item $item, array &$archivedPhotos): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        foreach ($item->photos()->pluck('path') as $path) {
            if (! $public->exists($path)) {
                continue;
            }

            $archivedPath = 'hidden-items/'.$path;
            $contents = $public->get($path);
            if ($contents === null || ! $private->put($archivedPath, $contents)) {
                throw ValidationException::withMessages(['action' => 'Unable to archive the Item photos. Please try again.']);
            }

            $archivedPhotos[$path] = $archivedPath;
            if (! $public->delete($path)) {
                throw ValidationException::withMessages(['action' => 'Unable to remove the public Item photos. Please try again.']);
            }
        }
    }

    private function restorePhotos(int $itemId, array $archivedPhotos): void
    {
        DB::transaction(function () use ($itemId, $archivedPhotos) {
            $item = Item::visible()->lockForUpdate()->find($itemId);
            if ($item === null) {
                return;
            }

            $public = Storage::disk('public');
            $private = Storage::disk('local');

            foreach ($item->photos()->pluck('path')->intersect(array_keys($archivedPhotos)) as $path) {
                $archivedPath = $archivedPhotos[$path];
                $contents = $private->get($archivedPath);
                if ($public->exists($path) || ($contents !== null && $public->put($path, $contents))) {
                    $private->delete($archivedPath);
                }
            }
        });
    }
}
