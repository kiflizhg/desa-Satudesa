@extends('layouts.app')
@section('title', 'Kata Sandi Baru — SatuDesa Cipakat')
@section('content')
<section class="bg-forest-50 py-14 sm:py-20">
    <div class="container-site max-w-xl">
        <div class="panel p-6 sm:p-9">
            <p class="section-kicker">Akun perangkat dan pengelola</p>
            <h1 class="mt-2 text-2xl font-extrabold text-forest-900">Buat kata sandi baru</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600">Gunakan kata sandi yang berbeda dari sebelumnya dan minimal 12 karakter.</p>
            <form class="mt-6 grid gap-4" method="POST" action="{{ route('password.update') }}">@csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label class="grid gap-2 text-sm font-bold text-slate-700">Email akun<input class="field" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required></label>
                <label class="grid gap-2 text-sm font-bold text-slate-700">Kata sandi baru<input class="field" type="password" name="password" autocomplete="new-password" required minlength="12"></label>
                <label class="grid gap-2 text-sm font-bold text-slate-700">Ulangi kata sandi baru<input class="field" type="password" name="password_confirmation" autocomplete="new-password" required minlength="12"></label>
                <button class="btn-primary justify-self-start">Simpan kata sandi baru</button>
            </form>
        </div>
    </div>
</section>
@endsection
