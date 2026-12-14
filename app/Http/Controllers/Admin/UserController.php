<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()->with('faculty')->orderBy('name')->orderBy('id')->paginate(20);

        return view('admin.users', compact('users'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403, 'You cannot block your own account.');

        $user->is_blocked = true;
        $user->save();

        return to_route('admin.users.index')->with('status', 'Account blocked.');
    }
}
