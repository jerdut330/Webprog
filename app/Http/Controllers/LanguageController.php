<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LanguageController extends Controller
{
    /** Remember the chosen language in the session and go back to the same page. */
    public function __invoke(Request $request, string $locale)
    {
        $request->session()->put('locale', $locale);

        return redirect()->back(fallback: route('home'));
    }
}
