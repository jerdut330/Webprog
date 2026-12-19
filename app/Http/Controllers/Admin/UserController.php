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

    // PUT /admin/users/{user}: block (is_blocked=1) or unblock (is_blocked=0) an account.
    public function update(Request $request, User $user)
    {
        abort_if($request->user()->is($user), 403, 'You cannot block your own account.');

        $validateData = $request->validate([
            'is_blocked' => 'required|boolean',
        ]);

        $user->is_blocked = $validateData['is_blocked'];
        $user->save();

        $message = $user->is_blocked ? __('Account blocked.') : __('Account unblocked.');

        return redirect()->route('admin.users.index')->with('status', $message);
    }
}
