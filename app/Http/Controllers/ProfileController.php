<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profiles.edit', [
            'user' => $request->user(),
            'faculties' => Faculty::orderBy('name')->get(),
        ]);
    }

    public function show(User $user): View
    {
        return view('profiles.show', ['user' => $user]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'major' => ['required', 'string', 'max:100'],
            'whatsapp' => ['nullable', 'string', 'regex:/^\+?[1-9][0-9]{7,14}$/'],
        ], [
            'whatsapp.regex' => 'Include the country code and use digits only, for example +628123456789.',
        ]);

        if (isset($data['whatsapp'])) {
            $data['whatsapp'] = ltrim($data['whatsapp'], '+');
        }

        $request->user()->update($data);

        return to_route('profile.edit')->with('status', 'Profile updated.');
    }
}
