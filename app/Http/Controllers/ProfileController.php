<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\Item;
use App\Models\User;
use App\Queries\CommunityImpact;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    // GET /profile/edit
    public function edit(Request $request)
    {
        return view('profiles.edit', [
            'user' => $request->user(),
            'faculties' => Faculty::orderBy('name')->get(),
        ]);
    }

    // GET /students/{user}: public profile with impact and items.
    public function show(User $user, CommunityImpact $impact)
    {
        return view('profiles.show', [
            'user' => $user,
            'impact' => $impact->forStudent($user),
            'profileItems' => Item::visible()->whereBelongsTo($user, 'owner')
                ->with(['material.category', 'photos'])->latest()->latest('id')->paginate(12, ['*'], 'offers'),
        ]);
    }

    // PATCH /profile: save the edit profile form.
    public function update(Request $request)
    {
        $validateData = $request->validate([
            'name' => 'required|string|max:100',
            'faculty_id' => 'required|integer|exists:faculties,id',
            'major' => 'required|string|max:100',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_avatar' => 'sometimes|boolean',
            'whatsapp' => ['nullable', 'string', 'regex:/^\+?[1-9][0-9]{7,14}$/'],
        ], [
            'whatsapp.regex' => __('Include the country code and use digits only, for example +628123456789.'),
        ]);

        $request->user()->updateProfile($validateData, $request->file('avatar'), $request->boolean('remove_avatar'));

        return redirect()->route('profile.edit')->with('status', __('Profile updated.'));
    }
}
