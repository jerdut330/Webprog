<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class RegisterController extends Controller
{
    use RegistersUsers;

    public function showRegistrationForm(): View
    {
        return view('auth.register', ['faculties' => Faculty::orderBy('name')->get()]);
    }

    protected $redirectTo = '/profile/edit';

    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'major' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
    }

    protected function create(array $data): User
    {
        return User::create(Arr::only($data, ['name', 'faculty_id', 'major', 'email', 'password']));
    }
}
