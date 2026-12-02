@extends('layouts.workspace')
@section('title', 'Pesan Warga — SatuDesa')
@section('heading', 'Pesan warga tentang UMKM')
@section('workspace')
<div class="space-y-6">
    <section class="relative isolate overflow-hidden rounded-3xl bg-forest-900 p-6 text-white shadow-lg sm:p-8"><div class="absolute inset-y-0 right-0 -z-10 w-2/3 bg-gradient-to-l from-sun-400/20 to-transparent"></div><p class="text-xs font-extrabold uppercase tracking-[.18em] text-sun-400">Kotak masuk UMKM</p><h2 class="mt-3 text-2xl font-extrabold sm:text-3xl">Percakapan dengan warga</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-white/75">Setiap percakapan terhubung ke satu usaha. Balas pertanyaan, jelaskan keputusan, dan arahkan warga ke langkah berikutnya.</p></section>

    <section class="panel"><div class="mb-4"><h2 class="text-lg font-extrabold text-forest-900">Pesan per usaha</h2><p class="mt-1 text-sm text-slate-500">Pilih percakapan untuk membaca pesan dan membalas pemilik usaha.</p></div><div class="grid gap-3">
        @forelse($businesses as $business)
            @php($latestMessage = $business->latestMessage)
            @php($businessStatus = ['pending_review' => 'Menunggu pemeriksaan', 'approved' => 'Disetujui', 'revision_requested' => 'Perlu perbaikan', 'rejected' => 'Belum disetujui'][$business->status] ?? $business->status)
            <a class="group rounded-2xl border border-slate-200 p-4 transition hover:-translate-y-0.5 hover:border-forest-300 hover:shadow-md sm:p-5" href="{{ route('umkm.messages.show', $business) }}"><div class="flex flex-wrap items-start justify-between gap-3"><div class="min-w-0"><p class="text-xs font-bold uppercase tracking-wide text-forest-700">{{ $business->category?->name ?? 'Kategori usaha' }} · {{ $businessStatus }}</p><h3 class="mt-1 truncate text-lg font-extrabold text-forest-900 group-hover:text-forest-700">{{ $business->name }}</h3><p class="mt-1 text-sm text-slate-600">Warga: {{ $business->owner?->name ?? 'Akun warga tidak tersedia' }}</p></div>@if($business->unread_messages_count > 0)<span class="badge bg-amber-100 text-amber-900">{{ $business->unread_messages_count }} pesan baru</span>@else<span class="badge">Buka percakapan</span>@endif</div><p class="mt-3 line-clamp-2 text-sm text-slate-600">{{ $latestMessage?->message ?? 'Belum ada pesan.' }}</p><p class="mt-2 text-xs text-slate-400">{{ $latestMessage?->created_at?->format('d M Y · H:i') ?? '' }} <span class="font-bold text-forest-700">· Balas warga →</span></p></a>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 px-5 py-12 text-center"><span class="mx-auto grid size-12 place-items-center rounded-2xl bg-forest-50 text-forest-700"><x-icon name="message" class="size-6"/></span><h3 class="mt-4 font-extrabold text-forest-900">Belum ada pesan masuk</h3><p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">Pesan warga tentang pendaftaran atau perubahan usaha akan muncul di sini. Warga dapat memulai percakapan dari halaman Usaha Saya.</p></div>
        @endforelse
    </div><div class="mt-5">{{ $businesses->links() }}</div></section>
</div>
@endsection
