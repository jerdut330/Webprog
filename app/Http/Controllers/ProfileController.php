<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Models\Faculty;
use App\Models\Item;
use App\Models\User;
use App\Queries\CommunityImpact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profiles.edit', [
            'user' => $request->user(),
            'faculties' => Faculty::orderBy('name')->get(),
        ]);
    }

    public function show(User $user, CommunityImpact $impact): View
    {
        return view('profiles.show', [
            'user' => $user,
            'impact' => $impact->forStudent($user),
            'profileItems' => Item::visible()->whereBelongsTo($user, 'owner')
                ->with(['material.category', 'photos'])->latest()->latest('id')->paginate(12, ['*'], 'offers'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'major' => ['required', 'string', 'max:100'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['sometimes', 'boolean'],
            'whatsapp' => ['nullable', 'string', 'regex:/^\+?[1-9][0-9]{7,14}$/'],
        ], [
            'whatsapp.regex' => 'Include the country code and use digits only, for example +628123456789.',
        ]);

        if (isset($data['whatsapp'])) {
            $data['whatsapp'] = ltrim($data['whatsapp'], '+');
        }

        $studentId = $request->user()->id;
        unset($data['remove_avatar'], $data['avatar']);

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
            if (! $data['avatar']) {
                throw ValidationException::withMessages(['avatar' => 'Unable to store your avatar. Please try again.']);
            }
        } elseif ($request->boolean('remove_avatar')) {
            $data['avatar'] = null;
        }

        try {
            [$student, $previous] = DB::transaction(function () use ($studentId, $data) {
                $student = User::lockForUpdate()->findOrFail($studentId);
                if (array_key_exists('whatsapp', $data) && $data['whatsapp'] === null
                    && $this->hasOutstandingItems($student)) {
                    throw ValidationException::withMessages([
                        'whatsapp' => 'Keep a WhatsApp number while you have available items or active requests on your items.',
                    ]);
                }

                $previous = $student->avatar;
                $student->update($data);

                return [$student, $previous];
            });
        } catch (Throwable $exception) {
            if (isset($data['avatar'])) {
                Storage::disk('public')->delete($data['avatar']);
            }

            throw $exception;
        }

        if ($previous && $previous !== $student->avatar) {
            Storage::disk('public')->delete($previous);
        }

        return to_route('profile.edit')->with('status', 'Profile updated.');
    }

    private function hasOutstandingItems(User $student): bool
    {
        return Item::visible()->whereBelongsTo($student, 'owner')->where(fn ($items) => $items
            ->where('status', ItemStatus::Reserved)
            ->orWhere(fn ($available) => $available->available())
            ->orWhereHas('requests', fn ($requests) => $requests->active()))->exists();
    }
}
