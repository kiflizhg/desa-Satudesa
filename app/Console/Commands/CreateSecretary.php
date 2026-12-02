<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('satudesa:secretary')]
#[Description('Membuat akun Sekretaris Desa secara interaktif')]
class CreateSecretary extends Command
{
    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Jalankan secara interaktif untuk mengisi kata sandi secara aman.');

            return self::FAILURE;
        }
        $data = [
            'name' => $this->ask('Nama Sekretaris Desa'),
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
        User::query()->create($data + ['role' => 'sekretaris_desa']);
        $this->info('Akun Sekretaris Desa siap digunakan tanpa verifikasi email.');

        return self::SUCCESS;
    }
}
