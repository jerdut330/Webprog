<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    use AuthenticatesUsers {
        logout as endSession;
    }

    protected $redirectTo = '/';

    protected function credentials(Request $request): array
    {
        return $request->only('email', 'password') + ['is_blocked' => false];
    }

    /** Signing out clears the session, so carry the chosen language over to the new one. */
    public function logout(Request $request)
    {
        $locale = $request->session()->get('locale');
        $response = $this->endSession($request);

        if ($locale) {
            $request->session()->put('locale', $locale);
        }

        return $response;
    }
}
