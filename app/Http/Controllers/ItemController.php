<?php

namespace App\Http\Controllers;

use App\Models\Item;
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
        abort_if($item->hidden_at, 404);

        return view('items.show', compact('item'));
    }
}
