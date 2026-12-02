@extends('layouts.workspace')
@section('title', 'Percakapan UMKM — SatuDesa')
@section('heading', 'Percakapan UMKM')
@section('workspace')
<div class="mx-auto grid max-w-4xl gap-5">
    <section class="panel flex flex-wrap items-start justify-between gap-4"><div><p class="section-kicker">{{ $isAdmin ? 'Pemilik usaha · '.($business->owner?->name ?? 'Akun warga tidak tersedia') : 'Pesan pribadi untuk Admin UMKM' }}</p><h2 class="mt-1 text-2xl font-extrabold text-forest-900">{{ $business->name }}</h2><p class="mt-2 text-sm text-slate-600">Status: <span class="font-bold">{{ ['pending_review' => 'Menunggu pemeriksaan Admin UMKM', 'approved' => 'Disetujui', 'revision_requested' => 'Perlu perbaikan', 'rejected' => 'Belum disetujui'][$business->status] ?? $business->status }}</span> · Kategori: {{ $business->category?->name ?? 'Belum ditentukan' }}</p>
            @if($business->registration?->review_note)<div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950"><p class="font-bold">Catatan Admin UMKM</p><p class="mt-1 whitespace-pre-line">{{ $business->registration->review_note }}</p></div>@endif
        </div>@if($isAdmin)<a class="btn-secondary" href="{{ route('umkm-admin.messages.index') }}">← Kotak masuk</a>@else<a class="btn-secondary" href="{{ route('umkms.index') }}">← Usaha Saya</a>@endif</section>

    <section class="panel grid gap-4" aria-label="Riwayat pesan">
        <div class="flex items-center gap-3 border-b border-slate-100 pb-4"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-forest-50 text-forest-700"><x-icon name="message" class="size-5"/></span><div><h3 class="font-extrabold text-forest-900">Riwayat percakapan</h3><p class="text-xs text-slate-500">Hanya pemilik usaha ini dan Admin UMKM yang dapat melihat pesan.</p></div></div>
        @forelse($messages as $message)
            @php($sentByMe = $message->sender_id === auth()->id())
            <article class="max-w-[90%] rounded-2xl p-4 sm:max-w-[80%] {{ $sentByMe ? 'ml-auto rounded-br-md bg-forest-800 text-white' : 'rounded-bl-md bg-slate-100 text-slate-800' }}"><div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1"><p class="text-xs font-extrabold {{ $sentByMe ? 'text-white' : 'text-forest-800' }}">{{ $sentByMe ? 'Anda · '.($isAdmin ? 'Admin UMKM' : 'Warga') : ($isAdmin ? 'Warga · '.($message->sender?->name ?? 'Akun warga') : 'Admin UMKM') }}</p><time class="text-[11px] {{ $sentByMe ? 'text-white/70' : 'text-slate-400' }}">{{ $message->created_at->format('d M Y · H:i') }}</time></div><p class="mt-2 whitespace-pre-line text-sm leading-6">{{ $message->message }}</p></article>
        @empty
            <div class="py-8 text-center"><p class="font-bold text-slate-700">Belum ada pesan</p><p class="mt-1 text-sm text-slate-500">{{ $isAdmin ? 'Mulai dengan menyapa warga atau menjelaskan status pengajuannya.' : 'Tulis pertanyaan atau informasi tambahan untuk Admin UMKM.' }}</p></div>
        @endforelse
        <div>{{ $messages->links() }}</div>
    </section>

    <form class="panel grid gap-4" method="POST" action="{{ route('umkm.messages.store', $business) }}">@csrf<label class="grid gap-2 text-sm font-extrabold text-forest-900" for="message">{{ $isAdmin ? 'Balas kepada pemilik usaha' : 'Tulis pesan kepada Admin UMKM' }}<textarea class="field min-h-28" id="message" name="message" rows="4" maxlength="5000" placeholder="{{ $isAdmin ? 'Jelaskan keputusan atau langkah yang perlu dilakukan warga…' : 'Tanyakan status pengajuan atau jelaskan perbaikan yang sudah dilakukan…' }}" required>{{ old('message') }}</textarea></label><p class="text-xs leading-5 text-slate-500">Balasan akan tersimpan di percakapan ini dan penerima mendapat notifikasi.</p>@error('message')<p class="text-sm text-red-700">{{ $message }}</p>@enderror<button class="btn-primary justify-self-start">{{ $isAdmin ? 'Kirim balasan' : 'Kirim ke Admin UMKM' }}</button></form>
</div>
@endsection
