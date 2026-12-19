<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * "Login with GitHub" (Laravel Socialite).
 *
 * A returning student is signed in straight away. A new student first finishes
 * their profile, because Offcut needs a faculty and major for the leaderboard.
 * Until then their GitHub details wait in the session under 'github_signup'.
 */
class GitHubController extends Controller
{
    // GET /auth/github/redirect: send the student to GitHub.
    public function redirect()
    {
        // No OAuth app configured (the button is hidden too): don't send students to a broken GitHub page.
        if (! config('services.github.client_id')) {
            return redirect()->route('login')->withErrors(['github' => __('Login with GitHub is not available right now.')]);
        }

        return Socialite::driver('github')->redirect();
    }

    // GET /auth/github/callback: GitHub sends the student back here.
    public function callback(Request $request)
    {
        try {
            $github = Socialite::driver('github')->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors(['github' => __('GitHub sign-in was cancelled or failed. Please try again.')]);
        }

        $user = User::where('github_id', $github->getId())->first()
            ?? ($github->getEmail() ? User::where('email', $github->getEmail())->first() : null);

        if ($user) {
            if ($user->is_blocked) {
                return redirect()->route('login')->withErrors(['github' => __('Your account has been blocked.')]);
            }

            // An account registered with the same email is linked to GitHub on first use.
            $user->forceFill(['github_id' => $github->getId()])->save();
            Auth::login($user, remember: true);
            $request->session()->regenerate();

            return redirect()->intended(route('home'));
        }

        $request->session()->put('github_signup', [
            'id' => (string) $github->getId(),
            'name' => $github->getName() ?: $github->getNickname(),
            'email' => $github->getEmail(),
        ]);

        return redirect()->route('github.complete');
    }

    // GET /auth/github/complete: the finish-signup form.
    public function create(Request $request)
    {
        if (! $signup = $request->session()->get('github_signup')) {
            return redirect()->route('login');
        }

        return view('auth.github-complete', [
            'signup' => $signup,
            'faculties' => Faculty::orderBy('name')->get(),
        ]);
    }

    // POST /auth/github/complete: create the account.
    public function store(Request $request)
    {
        if (! $signup = $request->session()->get('github_signup')) {
            return redirect()->route('login');
        }

        $validateData = $request->validate([
            'name' => 'required|string|max:100',
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'major' => 'required|string|max:100',
            'email' => 'required|string|email|max:255|unique:users',
        ]);

        $user = User::create($validateData + ['github_id' => $signup['id']]);
        $request->session()->forget('github_signup');

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('profile.edit')->with('status', __('Welcome to Offcut, :name!', ['name' => $user->name]));
    }
}
