@extends('layouts.app')
@section('title', 'Masuk — SatuDesa Cipakat')
@section('content')
<section class="relative overflow-hidden bg-forest-50 py-16 sm:py-24">
    <div class="absolute -right-32 top-10 size-96 rounded-full bg-sun-400/15 blur-3xl"></div>
    <div class="container-site relative grid overflow-hidden rounded-[2rem] bg-white shadow-2xl shadow-forest-900/10 lg:grid-cols-[.85fr_1.15fr]">
        <div class="hidden bg-forest-900 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div><span class="inline-flex rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-sun-400">PORTAL WARGA</span><h1 class="mt-6 text-4xl font-extrabold tracking-tight">Semua urusan desa,<br>lebih dekat.</h1><p class="mt-4 text-sm leading-7 text-forest-100/65">Masuk untuk mengajukan layanan, menyampaikan aspirasi, melacak pengaduan, dan mengelola profil Anda.</p></div>
            <p class="text-xs text-forest-100/40">Akun pemerintah desa dan pengurus lembaga dibuat oleh Sekretaris Desa.</p>
        </div>
        <div class="p-7 sm:p-12 lg:p-16"><p class="section-kicker">Selamat datang kembali</p><h2 class="mt-3 text-3xl font-extrabold tracking-tight text-forest-900">Masuk ke akun Anda</h2><p class="mt-2 text-sm text-slate-500">Gunakan email yang terdaftar di Desa Cipakat.</p>
            <form method="POST" action="{{ route('login') }}" class="mt-8 grid gap-5">@csrf
                <label class="grid gap-2 text-sm font-bold text-slate-700">Alamat email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 font-normal outline-none focus:border-forest-500 focus:ring-4 focus:ring-forest-100">@error('email')<span class="text-xs font-semibold text-red-600">{{ $message }}</span>@enderror</label>
                <label class="grid gap-2 text-sm font-bold text-slate-700">Kata sandi<span class="relative"><input id="password" type="password" name="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 pr-14 font-normal outline-none focus:border-forest-500 focus:ring-4 focus:ring-forest-100"><button type="button" data-password-toggle="password" aria-label="Tampilkan kata sandi" aria-pressed="false" class="absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-xl text-slate-500 hover:bg-forest-50 hover:text-forest-800 focus-visible:outline-2 focus-visible:outline-forest-600"><x-icon name="eye" data-password-eye-visible class="size-5"/><x-icon name="eye-off" data-password-eye-hidden class="hidden size-5"/></button></span>@error('password')<span class="text-xs font-semibold text-red-600">{{ $message }}</span>@enderror</label>
                <label class="flex items-center gap-2 text-sm text-slate-500"><input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-forest-600"> Ingat saya</label>
                <button class="rounded-xl bg-forest-700 px-5 py-3.5 text-sm font-extrabold text-white hover:bg-forest-800">Masuk</button>
            </form>
            <p class="mt-4 text-center text-sm"><a href="{{ route('password.request') }}" class="font-bold text-forest-700">Lupa kata sandi perangkat atau pengelola?</a></p>
            <p class="mt-2 text-center text-sm text-slate-500">Warga lupa email dan kata sandi? <a href="{{ route('resident-recovery.create') }}" class="font-bold text-forest-700">Ajukan pemulihan akun</a></p>
            <p class="mt-6 text-center text-sm text-slate-500">Belum punya akun warga? <a href="{{ route('register') }}" class="font-extrabold text-forest-600">Daftar sekarang</a></p>
        </div>
    </div>
</section>
@endsection
