<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\RemadePost;
use App\Queries\CommunityImpact;

class HomeController extends Controller
{
    // GET /: the home page with campus impact, newest items and the latest Remade post.
    public function __invoke(CommunityImpact $impact)
    {
        return view('welcome', [
            'impact' => $impact->campus(),
            'project' => RemadePost::with('photos')->latest()->latest('id')->first(),
            'items' => Item::available()->with(['material.category', 'photos'])->latest()->latest('id')->limit(3)->get(),
        ]);
    }
}
