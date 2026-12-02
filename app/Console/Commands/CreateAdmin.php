<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('satudesa:admin')]
#[Description('Membuat akun Admin utama secara interaktif')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Jalankan secara interaktif untuk mengisi kata sandi admin secara aman.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->ask('Nama Admin'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Kata sandi (minimal 12 karakter)'),
        ];
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'lowercase', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(12)],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($data): void {
            $role = Role::query()->where('slug', 'admin_utama')->firstOrFail();
            $user = User::query()->create($data + [
                'account_status' => 'active',
                'verification_status' => 'not_required',
            ]);
            $user->roles()->attach($role->id);
        });
        $this->info('Akun Admin utama siap digunakan.');

        return self::SUCCESS;
    }
}
