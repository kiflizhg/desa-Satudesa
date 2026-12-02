<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::query()->create([
                ...$request->safe()->only(['name', 'email', 'password']),
                'account_status' => 'active',
                'verification_status' => 'pending',
            ]);
            $user->roles()->attach(Role::query()->where('slug', 'warga')->value('id'));
            $user->residentProfile()->create($request->safe()->only(['nik', 'phone', 'address']));

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('accounts.status');
    }
}
