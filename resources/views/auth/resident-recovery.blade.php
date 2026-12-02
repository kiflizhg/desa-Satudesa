@extends('layouts.app')
@section('title', 'Pemulihan Akun Warga — SatuDesa Cipakat')
@section('content')
<section class="bg-forest-50 py-12 sm:py-16">
    <div class="container-site max-w-3xl">
        <div class="panel p-6 sm:p-9">
            <p class="section-kicker">Bantuan akun warga</p>
            <h1 class="mt-2 text-2xl font-extrabold text-forest-900">Lupa email dan kata sandi?</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600">Ajukan email dan kata sandi baru. Admin Utama akan mencocokkan NIK dan nomor telepon pada data pendaftaran Anda. Perubahan baru berlaku setelah permintaan disetujui.</p>
            <ol class="mt-5 grid gap-3 sm:grid-cols-3">
                <li class="rounded-xl bg-forest-50 p-4 text-sm"><b class="block text-forest-900">1. Isi data lama</b><span class="mt-1 block leading-5 text-slate-600">Gunakan NIK dan nomor telepon yang didaftarkan.</span></li>
                <li class="rounded-xl bg-forest-50 p-4 text-sm"><b class="block text-forest-900">2. Buat akses baru</b><span class="mt-1 block leading-5 text-slate-600">Masukkan email yang dapat Anda buka dan kata sandi baru.</span></li>
                <li class="rounded-xl bg-forest-50 p-4 text-sm"><b class="block text-forest-900">3. Tunggu pemeriksaan</b><span class="mt-1 block leading-5 text-slate-600">Admin Utama memeriksa data sebelum akun dapat digunakan.</span></li>
            </ol>
            <form class="mt-6 grid gap-4 sm:grid-cols-2" method="POST" action="{{ route('resident-recovery.store') }}">@csrf
                <label class="grid gap-2 text-sm font-bold text-slate-700">NIK (16 angka)<input class="field" type="text" name="nik" inputmode="numeric" autocomplete="off" maxlength="16" value="{{ old('nik') }}" required></label>
                <label class="grid gap-2 text-sm font-bold text-slate-700">Nomor telepon lama<input class="field" type="tel" name="phone" autocomplete="tel" value="{{ old('phone') }}" required></label>
                <label class="grid gap-2 text-sm font-bold text-slate-700 sm:col-span-2">Email baru yang dapat Anda buka<input class="field" type="email" name="new_email" autocomplete="email" value="{{ old('new_email') }}" required></label>
                <label class="grid gap-2 text-sm font-bold text-slate-700">Kata sandi baru (minimal 12 karakter)<input class="field" type="password" name="password" autocomplete="new-password" minlength="12" required></label>
                <label class="grid gap-2 text-sm font-bold text-slate-700">Ulangi kata sandi baru<input class="field" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></label>
                <button class="btn-primary justify-self-start sm:col-span-2">Kirim untuk diperiksa Admin</button>
            </form>
            <p class="mt-5 text-xs leading-5 text-slate-500">Jangan bagikan kata sandi kepada siapa pun. Jika nomor telepon lama sudah tidak digunakan, datang ke kantor desa agar petugas dapat memeriksa identitas Anda secara langsung.</p>
            <a href="{{ route('login') }}" class="mt-4 inline-flex text-sm font-bold text-forest-700">Kembali ke halaman masuk</a>
        </div>
    </div>
</section>
@endsection
