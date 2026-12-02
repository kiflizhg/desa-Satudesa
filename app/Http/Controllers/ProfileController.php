<?php

namespace App\Http\Controllers;

use App\Services\AccountActivityLogger;
use App\Services\AccountManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile', ['user' => $request->user()->load('residentProfile')]);
    }

    public function update(Request $request, AccountActivityLogger $activityLogger): RedirectResponse
    {
        $user = $request->user();
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'confirmed', Password::min(12)],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
        if ($user->hasRole('warga')) {
            $rules += [
                'phone' => ['required', 'string', 'max:30'],
                'address' => ['required', 'string', 'max:500'],
                'nik' => ['required', 'digits:16', Rule::unique('resident_profiles', 'nik')->ignore($user->residentProfile?->id)],
            ];
        }
        $data = $request->validate($rules);
        unset($data['current_password']);
        $avatar = $request->file('avatar');
        unset($data['avatar']);
        $oldAvatarPath = $user->avatar_path;
        if ($avatar !== null) {
            $data['avatar_path'] = $avatar->store('profiles', 'public');
        }
        $residentData = collect($data)->only(['phone', 'address', 'nik'])->all();
        unset($data['phone'], $data['address'], $data['nik']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $passwordWasChanged = isset($data['password']);
        DB::transaction(function () use ($user, $data, $residentData, $passwordWasChanged, $activityLogger): void {
            $user->update($data);
            if ($residentData !== []) {
                $user->residentProfile()->updateOrCreate(['user_id' => $user->id], $residentData);
            }
            if ($passwordWasChanged) {
                $activityLogger->record($user, 'account.password_changed', $user, ['channel' => 'profile']);
            }
        });
        if ($avatar !== null && $oldAvatarPath !== null) {
            Storage::disk('public')->delete($oldAvatarPath);
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function destroy(Request $request, AccountManagementService $service): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'confirmation' => ['required', 'in:HAPUS AKUN'],
        ], [
            'confirmation.in' => 'Ketik HAPUS AKUN untuk memastikan penghapusan akun.',
        ]);

        $service->deleteOwnResidentAccount($request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Akun Anda telah dihapus.');
    }

    public function notifications(Request $request): View
    {
        return view('notifications', ['notifications' => $request->user()->notifications()->latest()->paginate(20)]);
    }

    public function readNotification(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->markAsRead();

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }
}
