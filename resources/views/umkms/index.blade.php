@extends('layouts.workspace')
@section('title', 'Usaha Saya — SatuDesa')
@section('heading', 'Usaha dan komunikasi UMKM')
@section('workspace')
<div class="space-y-6">
    <section class="relative isolate overflow-hidden rounded-3xl bg-forest-900 p-6 text-white shadow-lg sm:p-8"><div class="absolute inset-y-0 right-0 -z-10 w-2/3 bg-gradient-to-l from-sun-400/20 to-transparent"></div><p class="text-xs font-extrabold uppercase tracking-[.18em] text-sun-400">Usaha warga</p><h2 class="mt-3 text-2xl font-extrabold sm:text-3xl">Daftarkan dan kelola usaha Anda</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-white/75">Alurnya sederhana: kirim pendaftaran → Admin UMKM memeriksa → baca keputusan atau catatan → hubungi Admin UMKM jika perlu bertanya atau memperbaiki data.</p></section>

    @if(! auth()->user()->isVerifiedResident())
        <section class="panel border-l-4 border-l-amber-500"><h3 class="font-bold text-forest-900">Akun warga menunggu verifikasi</h3><p class="mt-2 text-sm text-slate-600">Setelah Admin Utama memverifikasi akun Anda, pendaftaran UMKM bisa dikirim kepada Admin UMKM.</p></section>
    @else
        <details class="panel" @if($errors->any()) open @endif><summary class="min-h-11 cursor-pointer content-center font-bold text-forest-900">+ Daftarkan usaha baru</summary><p class="mt-2 text-sm text-slate-500">Data ini dikirim khusus kepada Admin UMKM untuk diperiksa.</p><form class="mt-5 grid gap-4 sm:grid-cols-2" method="POST" action="{{ route('umkms.store') }}">@csrf
            <label class="grid gap-1 text-sm font-bold">Nama usaha<input class="field" name="name" maxlength="200" value="{{ old('name') }}" required></label>
            <label class="grid gap-1 text-sm font-bold">Jenis usaha<select class="field" name="category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
            <label class="grid gap-1 text-sm font-bold sm:col-span-2">Ceritakan usaha Anda<textarea class="field min-h-28" name="description" maxlength="5000" required>{{ old('description') }}</textarea></label>
            <label class="grid gap-1 text-sm font-bold">Telepon usaha<input class="field" name="phone" maxlength="30" value="{{ old('phone') }}" required></label><label class="grid gap-1 text-sm font-bold">Alamat usaha<input class="field" name="address" maxlength="500" value="{{ old('address') }}" required></label>
            <label class="grid gap-1 text-sm font-bold">Instagram<input class="field" type="url" name="social_links[instagram]" value="{{ old('social_links.instagram') }}" placeholder="https://instagram.com/akun"></label><label class="grid gap-1 text-sm font-bold">Facebook<input class="field" type="url" name="social_links[facebook]" value="{{ old('social_links.facebook') }}" placeholder="https://facebook.com/akun"></label><label class="grid gap-1 text-sm font-bold">TikTok<input class="field" type="url" name="social_links[tiktok]" value="{{ old('social_links.tiktok') }}" placeholder="https://tiktok.com/@akun"></label><label class="grid gap-1 text-sm font-bold">Situs usaha<input class="field" type="url" name="social_links[website]" value="{{ old('social_links.website') }}" placeholder="https://contoh.id"></label><button class="btn-primary justify-self-start sm:col-span-2">Kirim pendaftaran</button>
        </form></details>
    @endif

    <section class="grid gap-4" aria-label="Daftar usaha Anda">
        @forelse($businesses as $business)
            @php
                $businessStatus = [
                    'pending_review' => 'Sedang diperiksa Admin UMKM',
                    'approved' => 'Disetujui — bisa kelola produk',
                    'revision_requested' => 'Perlu perbaikan — baca catatan Admin',
                    'rejected' => 'Belum disetujui — hubungi Admin UMKM',
                ][$business->status] ?? \Illuminate\Support\Str::headline($business->status);
            @endphp
            <article class="panel transition duration-300 hover:-translate-y-0.5 hover:border-forest-200 hover:shadow-md">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="section-kicker">{{ $business->category?->name ?? 'Jenis usaha belum tersedia' }}</p><h2 class="mt-2 text-xl font-extrabold text-forest-900">{{ $business->name }}</h2></div><span class="badge">{{ $businessStatus }}</span></div>
                <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $business->description }}</p><p class="mt-3 text-xs text-slate-500">{{ $business->phone }} · {{ $business->address }}</p>
                @if($business->registration?->review_note)<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"><p class="font-bold">Catatan dari Admin UMKM</p><p class="mt-1 whitespace-pre-line">{{ $business->registration->review_note }}</p><p class="mt-2 text-xs">Jika ada yang belum jelas, balas melalui tombol percakapan di bawah.</p></div>@endif
                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    <a class="btn-secondary" href="{{ route('umkm.messages.show', $business) }}"><x-icon name="message" class="size-4"/>{{ $business->unread_messages_count > 0 ? 'Baca pesan Admin ('.$business->unread_messages_count.')' : 'Hubungi Admin UMKM' }}</a>
                    @if($business->status === 'approved')<a class="btn-primary" href="{{ route('business-products.index') }}">Kelola produk dan jasa</a>@endif
                    @if(in_array($business->status, ['approved', 'revision_requested'], true))
                        <details class="basis-full rounded-2xl border border-slate-200 p-4"><summary class="min-h-10 cursor-pointer content-center text-sm font-bold text-forest-800">{{ $business->status === 'revision_requested' ? 'Perbaiki data usaha' : 'Ubah data usaha' }}</summary><p class="mt-1 text-sm text-slate-500">Perubahan akan diperiksa kembali oleh Admin UMKM.</p><form class="mt-4 grid gap-3 sm:grid-cols-2" method="POST" action="{{ route('umkms.update', $business) }}">@csrf @method('PATCH')<label class="grid gap-1 text-sm font-bold">Nama usaha<input class="field" name="name" value="{{ $business->name }}" required></label><label class="grid gap-1 text-sm font-bold">Jenis usaha<select class="field" name="category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected($business->category_id === $category->id)>{{ $category->name }}</option>@endforeach</select></label><label class="grid gap-1 text-sm font-bold sm:col-span-2">Deskripsi<textarea class="field min-h-24" name="description" required>{{ $business->description }}</textarea></label><label class="grid gap-1 text-sm font-bold">Telepon<input class="field" name="phone" value="{{ $business->phone }}" required></label><label class="grid gap-1 text-sm font-bold">Alamat<input class="field" name="address" value="{{ $business->address }}" required></label><label class="grid gap-1 text-sm font-bold">Instagram<input class="field" type="url" name="social_links[instagram]" value="{{ $business->social_links['instagram'] ?? '' }}"></label><label class="grid gap-1 text-sm font-bold">Facebook<input class="field" type="url" name="social_links[facebook]" value="{{ $business->social_links['facebook'] ?? '' }}"></label><label class="grid gap-1 text-sm font-bold">TikTok<input class="field" type="url" name="social_links[tiktok]" value="{{ $business->social_links['tiktok'] ?? '' }}"></label><label class="grid gap-1 text-sm font-bold">Situs usaha<input class="field" type="url" name="social_links[website]" value="{{ $business->social_links['website'] ?? '' }}"></label><button class="btn-primary justify-self-start sm:col-span-2">Kirim untuk diperiksa</button></form></details>
                    @endif
                </div>
            </article>
        @empty
            <div class="panel py-10 text-center"><span class="mx-auto grid size-12 place-items-center rounded-2xl bg-forest-50 text-forest-700"><x-icon name="store" class="size-6"/></span><h3 class="mt-4 font-extrabold text-forest-900">Belum ada usaha terdaftar</h3><p class="mt-2 text-sm text-slate-500">Gunakan formulir di atas untuk mengajukan usaha. Admin UMKM akan mengirim keputusan melalui halaman ini dan notifikasi.</p></div>
        @endforelse
    </section>
</div>
@endsection
