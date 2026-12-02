@extends('layouts.workspace')
@section('heading', 'Pengaturan akun')
@section('workspace')
<div class="mx-auto grid max-w-4xl gap-6">
    <section class="relative isolate overflow-hidden rounded-3xl bg-forest-900 p-6 text-white shadow-lg sm:p-8">
        <div class="absolute inset-y-0 right-0 -z-10 w-2/3 bg-gradient-to-l from-sun-400/20 to-transparent"></div>
        <p class="text-xs font-extrabold uppercase tracking-[.18em] text-sun-400">Akun dan keamanan</p>
        <h2 class="mt-3 text-2xl font-extrabold sm:text-3xl">Profil akun Anda</h2>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-white/75">Perbarui nama, foto profil, dan kata sandi. Email digunakan untuk masuk dan hanya dapat diubah melalui proses bantuan akun.</p>
    </section>

    <form class="panel grid gap-6" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
        @csrf @method('PATCH')
        <div class="flex flex-col gap-4 rounded-2xl bg-forest-50 p-5 sm:flex-row sm:items-center">
            <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white text-2xl font-extrabold text-forest-800 ring-4 ring-white shadow-sm">
                @if($user->avatar_path)
                    <img src="{{ asset('storage/'.$user->avatar_path) }}" alt="Foto profil {{ $user->name }}" class="size-full object-cover">
                @else
                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
                @endif
            </div>
            <div class="min-w-0 flex-1"><p class="font-extrabold text-forest-900">{{ $user->name }}</p><p class="mt-1 break-all text-sm text-slate-600">{{ $user->email }}</p><p class="mt-1 text-xs font-bold uppercase tracking-wide text-forest-700">{{ \App\Models\User::ROLES[$user->role] ?? $user->role }}</p></div>
            <label class="grid gap-2 text-sm font-bold text-forest-900">Foto profil <input class="field max-w-full text-sm" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"><span class="text-xs font-normal text-slate-500">JPG, PNG, WebP · maksimal 3 MB</span>@error('avatar')<span class="text-xs font-semibold text-red-700">{{ $message }}</span>@enderror</label>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="name" label="Nama lengkap" :value="$user->name"/>
            <label class="grid gap-2 text-sm font-bold text-forest-900">Email masuk <input class="field bg-slate-50 text-slate-500" value="{{ $user->email }}" disabled><span class="text-xs font-normal text-slate-500">Email tidak berubah saat menyimpan profil.</span></label>
        </div>
        @if($user->hasRole('warga'))
            <div class="grid gap-4 border-t border-slate-100 pt-5"><div><p class="section-kicker">Data warga</p><h3 class="mt-1 font-extrabold text-forest-900">Kontak dan alamat</h3></div><div class="grid gap-5 sm:grid-cols-2"><x-field name="nik" label="NIK" :value="$user->residentProfile?->nik"/><x-field name="phone" label="Nomor telepon" :value="$user->residentProfile?->phone"/><div class="sm:col-span-2"><x-field name="address" label="Alamat" type="textarea" :value="$user->residentProfile?->address"/></div></div></div>
        @endif
        <div class="grid gap-4 border-t border-slate-100 pt-5"><div><p class="section-kicker">Keamanan akun</p><h3 class="mt-1 font-extrabold text-forest-900">Ganti kata sandi</h3><p class="mt-1 text-sm text-slate-500">Kosongkan bagian ini jika tidak ingin mengganti kata sandi. Untuk mengganti, isi kata sandi saat ini dan ulangi kata sandi baru.</p></div><div class="grid gap-5 sm:grid-cols-2"><x-field name="current_password" label="Kata sandi saat ini" type="password" :required="false"/><span class="hidden sm:block"></span><x-field name="password" label="Kata sandi baru (minimal 12 karakter)" type="password" :required="false"/><x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" :required="false"/></div></div>
        <button class="btn-primary justify-self-start">Simpan perubahan</button>
    </form>

    @if($user->hasRole('warga'))
        <section class="panel border-red-200" aria-labelledby="hapus-akun-title"><p class="section-kicker text-red-700">Tindakan permanen</p><h2 id="hapus-akun-title" class="mt-2 text-lg font-extrabold text-red-900">Hapus akun saya</h2><p class="mt-2 text-sm leading-6 text-slate-600">Akun Anda akan ditutup dan tidak bisa digunakan untuk masuk lagi. Riwayat laporan tetap disimpan untuk catatan pelayanan desa.</p><form class="mt-5 grid gap-4 sm:grid-cols-2" method="POST" action="{{ route('profile.destroy') }}" data-swal-confirm data-swal-confirm-title="Hapus akun Anda?" data-swal-confirm-text="Anda akan keluar dan akun ini tidak dapat dipakai lagi." data-swal-confirm-button="Ya, hapus akun">@csrf @method('DELETE')<x-field name="current_password" label="Kata sandi saat ini" type="password"/><x-field name="confirmation" label="Ketik HAPUS AKUN untuk melanjutkan"/><button class="min-h-11 justify-self-start rounded-xl bg-red-700 px-4 py-2 text-sm font-bold text-white hover:bg-red-800">Hapus akun saya</button></form></section>
    @endif
</div>
@endsection
