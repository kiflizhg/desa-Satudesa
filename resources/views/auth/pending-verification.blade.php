@extends('layouts.verification-status')
@section('title', 'Akun Menunggu Verifikasi — SatuDesa Cipakat')
@section('content')
<section class="w-full max-w-2xl rounded-[2rem] border border-slate-200 bg-white p-7 text-center shadow-xl shadow-forest-900/5 sm:p-12">
    <span class="mx-auto grid size-14 place-items-center rounded-2xl {{ $verificationStatus === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-forest-50 text-forest-700' }}"><x-icon :name="$verificationStatus === 'rejected' ? 'shield' : 'clock'" class="size-7"/></span>
    <p class="section-kicker mt-5">Status akun warga</p>
    @if($verificationStatus === 'rejected')
        <h1 class="mt-3 text-2xl font-extrabold text-red-800">Pendaftaran belum disetujui</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Akun belum dapat digunakan untuk layanan warga. Hubungi Admin Utama untuk meminta penjelasan.</p>
        @if($verificationNote)<p class="mt-4 rounded-xl bg-red-50 p-4 text-left text-sm text-red-800"><strong>Catatan Admin:</strong> {{ $verificationNote }}</p>@endif
    @else
        <h1 class="mt-3 text-2xl font-extrabold text-forest-900">Akun sedang diperiksa</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Admin Utama akan memeriksa data pendaftaran Anda. Setelah disetujui, Anda bisa mengajukan pelayanan dan mengirim laporan kepada Sekdes.</p>
        <p class="mt-5 rounded-xl bg-forest-50 p-4 text-sm text-forest-900">Anda akan dapat menggunakan fitur warga setelah pemeriksaan selesai.</p>
    @endif
</section>
@endsection
