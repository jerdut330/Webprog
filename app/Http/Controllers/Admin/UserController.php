<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // GET /admin/users
    public function index()
    {
        $users = User::query()->with('faculty')->orderBy('name')->orderBy('id')->paginate(20);

        return view('admin.users', ['users' => $users]);
    }

    // PATCH /admin/users/{user}: block an account.
    public function update(Request $request, User $user)
    {
        abort_if($request->user()->is($user), 403, 'You cannot block your own account.');

        $user->is_blocked = true;
        $user->save();

        return redirect()->route('admin.users.index')->with('status', __('Account blocked.'));
    }
}
