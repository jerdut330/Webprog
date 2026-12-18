<?php

namespace App\Http\Controllers;

use App\Queries\CommunityImpact;

class LeaderboardController extends Controller
{
    // GET /leaderboard: campus totals, faculty and student rankings by Eco Points.
    public function __invoke(CommunityImpact $impact)
    {
        return view('leaderboard.index', [
            'campus' => $impact->campus(),
            'faculties' => $impact->faculties()->orderByDesc('eco_points')->orderByDesc('materials_saved')
                ->orderBy('faculties.name')->orderBy('faculties.id')->get(),
            'students' => $impact->students()->with('faculty')->orderByDesc('eco_points')->orderByDesc('materials_saved')
                ->orderBy('users.name')->orderBy('users.id')->paginate(12),
        ]);
    }
}
