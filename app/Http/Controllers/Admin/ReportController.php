<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemReport;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // GET /admin: reports, unreviewed first.
    public function index()
    {
        $reports = ItemReport::query()
            ->with(['item', 'reporter'])
            ->orderByRaw('CASE WHEN reviewed_at IS NULL THEN 0 ELSE 1 END')
            ->latest('id')
            ->paginate(15);

        return view('admin.index', ['reports' => $reports]);
    }

    // PATCH /admin/reports/{report}: "review" just marks it done, "hide" also hides the item.
    public function update(Request $request, ItemReport $report)
    {
        $validateData = $request->validate([
            'action' => 'required|in:review,hide',
        ]);

        $hide = $validateData['action'] === 'hide';
        $report->markReviewed($hide);

        $message = $hide ? __('Item hidden and report reviewed.') : __('Report reviewed.');

        return redirect()->route('admin.index')->with('status', $message);
    }
}
