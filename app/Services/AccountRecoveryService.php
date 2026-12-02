<?php

namespace App\Services;

use App\Models\ResidentAccountRecovery;
use App\Models\ResidentProfile;
use App\Models\User;
use App\Notifications\PortalNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountRecoveryService
{
    public function __construct(private AccountActivityLogger $activityLogger) {}

    /** @param array{nik: string, phone: string, new_email: string, password: string} $data */
    public function requestResidentRecovery(array $data): void
    {
        $profile = ResidentProfile::query()->where('nik', $data['nik'])->with('user')->first();
        $submittedPhone = preg_replace('/\D+/', '', $data['phone']);
        $storedPhone = preg_replace('/\D+/', '', (string) $profile?->phone);

        if ($profile === null || $storedPhone === '' || ! hash_equals($storedPhone, $submittedPhone) || ! $profile->user?->hasRole('warga')) {
            return;
        }

        $resident = $profile->user;
        if (ResidentAccountRecovery::query()->where('user_id', $resident->id)->where('status', 'pending')->exists()) {
            return;
        }

        DB::transaction(function () use ($data, $resident): void {
            $recovery = ResidentAccountRecovery::query()->create([
                'user_id' => $resident->id,
                'new_email' => $data['new_email'],
                'new_password' => $data['password'],
                'status' => 'pending',
                'submitted_at' => now(),
            ]);

            $this->activityLogger->record($resident, 'resident.recovery_requested', null, ['channel' => 'identity_review']);
        });
    }

    public function resetOperationalPassword(User $user, string $password): void
    {
        if (! $user->canUseSystemMessages() || ! $user->isActive()) {
            throw ValidationException::withMessages(['email' => 'Akun ini tidak dapat menggunakan pemulihan melalui email.']);
        }

        DB::transaction(function () use ($user, $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
            $this->activityLogger->record($user, 'account.password_reset', $user, ['channel' => 'email']);
        });
    }

    public function reviewResidentRecovery(User $admin, ResidentAccountRecovery $recovery, string $status, ?string $note = null): ResidentAccountRecovery
    {
        if (! $admin->hasRole('admin_utama') || ! $admin->hasPermission('accounts.manage') || ! in_array($status, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages(['recovery' => 'Anda tidak diizinkan memeriksa permintaan ini.']);
        }
        if ($status === 'rejected' && blank($note)) {
            throw ValidationException::withMessages(['review_note' => 'Catatan alasan penolakan wajib diisi.']);
        }

        return DB::transaction(function () use ($admin, $recovery, $status, $note): ResidentAccountRecovery {
            $locked = ResidentAccountRecovery::query()->lockForUpdate()->findOrFail($recovery->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['recovery' => 'Permintaan pemulihan ini sudah diperiksa.']);
            }

            $resident = User::query()->lockForUpdate()->findOrFail($locked->user_id);
            if (! $resident->hasRole('warga')) {
                throw ValidationException::withMessages(['recovery' => 'Akun pemohon tidak lagi terdaftar sebagai warga.']);
            }

            if ($status === 'approved') {
                if (User::query()->where('email', $locked->new_email)->where('id', '!=', $resident->id)->exists()) {
                    throw ValidationException::withMessages(['recovery' => 'Email baru sudah dipakai akun lain. Minta warga mengajukan email yang berbeda.']);
                }
                if ($locked->new_password === null) {
                    throw ValidationException::withMessages(['recovery' => 'Kata sandi permintaan ini sudah tidak tersedia. Minta warga mengajukan ulang.']);
                }

                $resident->forceFill([
                    'email' => $locked->new_email,
                    'password' => $locked->new_password,
                    'email_verified_at' => null,
                    'verification_status' => 'approved',
                    'verification_note' => null,
                    'verification_reviewer_id' => $admin->id,
                    'verification_decided_at' => now(),
                ])->save();
                $resident->notify(new PortalNotice('Pemulihan akun Anda telah disetujui. Silakan masuk menggunakan email dan kata sandi baru.', route('login')));
            }

            $locked->update([
                'status' => $status,
                'reviewed_by' => $admin->id,
                'review_note' => $note,
                'reviewed_at' => now(),
                'new_password' => null,
            ]);
            $this->activityLogger->record($resident, 'resident.recovery_'.$status, $admin, ['review_status' => $status]);

            return $locked->fresh();
        });
    }

    public function sendOperationalResetLink(string $email): string
    {
        $user = User::query()->where('email', $email)->where('account_status', 'active')->first();
        if ($user?->canUseSystemMessages()) {
            return Password::sendResetLink(['email' => $email]);
        }

        return Password::RESET_LINK_SENT;
    }
}
