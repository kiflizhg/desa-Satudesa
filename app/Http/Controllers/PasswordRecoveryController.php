<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordRecoveryController extends Controller
{
    public function requestResetLink(): View
    {
        return view('auth.passwords.email');
    }

    public function sendResetLink(Request $request, AccountRecoveryService $service): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $service->sendOperationalResetLink($data['email']);

        return back()->with('success', 'Jika email terhubung dengan akun perangkat atau pengelola yang aktif, tautan reset akan dikirim. Warga yang lupa email gunakan formulir pemulihan warga.');
    }

    public function showResetForm(string $token, Request $request): View
    {
        return view('auth.passwords.reset', ['token' => $token, 'email' => $request->string('email')->toString()]);
    }

    public function reset(Request $request, AccountRecoveryService $service): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) use ($service): void {
            $service->resetOperationalPassword($user, $password);
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    public function residentRecoveryForm(): View
    {
        return view('auth.resident-recovery');
    }

    public function requestResidentRecovery(Request $request, AccountRecoveryService $service): RedirectResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'digits:16'],
            'phone' => ['required', 'string', 'max:30'],
            'new_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ], [
            'nik.digits' => 'NIK harus terdiri dari 16 angka.',
            'new_email.unique' => 'Email baru sudah digunakan. Masukkan email lain yang dapat Anda buka.',
            'password.min' => 'Kata sandi baru harus memiliki sedikitnya 12 karakter.',
        ]);

        $service->requestResidentRecovery($data);

        return back()->with('success', 'Permintaan diterima untuk diperiksa. Admin Utama akan mencocokkan NIK dan nomor telepon sebelum email dan kata sandi baru dapat digunakan.');
    }
}
