<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\View\View;

class RegisterController extends Controller
{
    use RegistersUsers;

    public function showRegistrationForm(): View
    {
        return view('auth.register', ['faculties' => Faculty::orderBy('name')->get()]);
    }
}
