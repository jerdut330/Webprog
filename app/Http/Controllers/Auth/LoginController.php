<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/';

    protected function credentials(Request $request): array
    {
        return $request->only('email', 'password') + ['is_blocked' => false];
    }

    // Say "blocked" only after the right password, so the message never reveals who has an account.
    protected function sendFailedLoginResponse(Request $request)
    {
        $user = User::where('email', $request->input('email'))->first();

        if ($user?->is_blocked && Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([$this->username() => [__('Your account has been blocked.')]]);
        }

        throw ValidationException::withMessages([$this->username() => [trans('auth.failed')]]);
    }
}
