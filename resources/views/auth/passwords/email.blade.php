@extends('layouts.app')
@section('title', 'Lupa Kata Sandi — SatuDesa Cipakat')
@section('content')
<section class="bg-forest-50 py-14 sm:py-20">
    <div class="container-site max-w-xl">
        <div class="panel p-6 sm:p-9">
            <p class="section-kicker">Bantuan masuk</p>
            <h1 class="mt-2 text-2xl font-extrabold text-forest-900">Atur ulang kata sandi</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600">Masukkan email akun perangkat atau pengelola. Jika akun ditemukan, tautan untuk membuat kata sandi baru akan dikirim ke email tersebut.</p>
            <form class="mt-6 grid gap-4" method="POST" action="{{ route('password.email') }}">@csrf
                <label class="grid gap-2 text-sm font-bold text-slate-700">Email akun<input class="field" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
                <button class="btn-primary justify-self-start">Kirim tautan reset</button>
            </form>
            <p class="mt-5 border-t border-slate-100 pt-4 text-sm leading-6 text-slate-600">Warga yang lupa email sekaligus kata sandi perlu mengajukan pemulihan dan menunggu pemeriksaan Admin Utama.</p>
            <div class="mt-4 flex flex-wrap gap-4 text-sm font-bold"><a href="{{ route('resident-recovery.create') }}" class="text-forest-700">Pemulihan akun warga</a><a href="{{ route('login') }}" class="text-slate-500">Kembali ke halaman masuk</a></div>
        </div>
    </div>
</section>
@endsection
