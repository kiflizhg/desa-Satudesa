@extends('layouts.app')

@section('title', 'Dashboard — SatuDesa Cipakat')

@section('content')
<main class="container-site py-10">
    <section class="rounded-3xl bg-forest-900 px-6 py-8 text-white shadow-lg sm:px-10">
        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-sun-400">{{ \App\Models\User::ROLES[$role] ?? 'Portal Desa Cipakat' }}</p>
        <h1 class="mt-3 text-3xl font-extrabold">Selamat datang, {{ $user->name }}</h1>
        <p class="mt-3 text-sm text-white/75">Akses layanan dan pekerjaan sesuai peran akun Anda.</p>
    </section>

    <section class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @if($user->hasPermission('accounts.manage'))
            <a class="panel transition hover:-translate-y-0.5" href="{{ route('accounts.index') }}"><p class="section-kicker">Administrasi</p><h2 class="mt-2 text-xl font-bold">Kelola akun warga dan perangkat</h2><p class="mt-2 text-sm text-slate-600">Verifikasi warga dan atur akun pemerintahan.</p></a>
        @endif
        @if($user->hasPermission('cms.manage'))
            <a class="panel transition hover:-translate-y-0.5" href="{{ route('cms.index') }}"><p class="section-kicker">Konten</p><h2 class="mt-2 text-xl font-bold">Kelola konten situs</h2><p class="mt-2 text-sm text-slate-600">Atur halaman, media, dan pengaturan situs.</p></a>
        @endif
        @if($user->hasPermission('reports.create') || $user->hasPermission('reports.view_all'))
            <a class="panel transition hover:-translate-y-0.5" href="{{ route('reports.index') }}"><p class="section-kicker">Laporan</p><h2 class="mt-2 text-xl font-bold">{{ $reportCount }} laporan · {{ $pendingReports }} perlu tindak lanjut</h2><p class="mt-2 text-sm text-slate-600">Pantau laporan dan aspirasi yang menjadi kewenangan Anda.</p></a>
        @endif
        @if($user->hasPermission('assignments.view_own'))
            <a class="panel transition hover:-translate-y-0.5" href="{{ route('assignments.index') }}"><p class="section-kicker">Penugasan</p><h2 class="mt-2 text-xl font-bold">{{ $myAssignments }} tugas aktif</h2><p class="mt-2 text-sm text-slate-600">Terima disposisi dan kirim hasil pekerjaan kepada Sekdes.</p></a>
        @endif
        @if($user->hasPermission('umkm.manage') || $user->hasPermission('umkm.own.manage'))
            <a class="panel transition hover:-translate-y-0.5" href="{{ route('umkms.index') }}"><p class="section-kicker">UMKM</p><h2 class="mt-2 text-xl font-bold">Pengelolaan usaha dan produk</h2><p class="mt-2 text-sm text-slate-600">Buka modul UMKM sesuai hak akses Anda.</p></a>
        @endif
        <a class="panel transition hover:-translate-y-0.5" href="{{ route('home') }}"><p class="section-kicker">Situs publik</p><h2 class="mt-2 text-xl font-bold">Lihat situs Desa Cipakat</h2><p class="mt-2 text-sm text-slate-600">Kembali ke halaman depan dan informasi publik desa.</p></a>
    </section>
</main>
@endsection
