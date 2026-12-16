<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\RemadePost;
use App\Queries\CommunityImpact;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(CommunityImpact $impact): View
    {
        return view('welcome', [
            'impact' => $impact->campus(),
            'project' => RemadePost::with('photos')->latest()->latest('id')->first(),
            'items' => Item::available()->with(['material.category', 'photos'])->latest()->latest('id')->limit(3)->get(),
        ]);
    }
}
