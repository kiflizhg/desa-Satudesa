@extends('layouts.workspace')
@section('title', 'Belanja Desa — Ruang Warga')
@section('heading', 'Belanja Desa')
@section('workspace')
<div class="space-y-6">
    <section class="relative isolate min-h-44 overflow-hidden rounded-3xl bg-forest-900 text-white shadow-lg sm:min-h-52">
        <img src="{{ asset('image/umkm.jpg') }}" alt="Warga mengikuti kegiatan UMKM desa" class="absolute inset-0 -z-20 h-full w-full object-cover object-center">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-forest-950/90 via-forest-900/65 to-forest-900/10"></div>
        <div class="flex min-h-44 max-w-lg flex-col justify-end p-5 sm:min-h-52 sm:p-7"><p class="text-xs font-extrabold uppercase tracking-[.16em] text-sun-400">PASAR WARGA</p><h2 class="mt-2 text-2xl font-extrabold leading-tight sm:text-3xl">Produk lokal, dekat dari rumah.</h2><p class="mt-2 text-sm text-white/85">Pilih produk warga Cipakat, lihat harganya, lalu pesan langsung dari sini.</p></div>
    </section>

    <form method="GET" action="{{ route('resident.marketplace') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:grid-cols-[1fr_12rem_auto] sm:p-4">
        <label class="relative"><span class="sr-only">Cari produk atau penjual</span><x-icon name="search" class="pointer-events-none absolute left-3 top-3 size-5 text-slate-400"/><input class="field min-h-11 pl-10" type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Cari produk atau penjual"></label>
        <label><span class="sr-only">Pilih kategori</span><select class="field min-h-11" name="category"><option value="">Semua kategori</option>@foreach($categories as $key => $label)<option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>@endforeach</select></label>
        <button class="btn-primary min-h-11 gap-2"><x-icon name="search" class="size-4"/>Cari produk</button>
    </form>

    <section>
        <div class="mb-3 flex items-end justify-between gap-3"><div><p class="section-kicker">Etalase warga</p><h2 class="mt-1 text-lg font-extrabold text-forest-900">Produk pilihan</h2></div><span class="text-xs text-slate-500">{{ $products->total() }} produk</span></div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
            @forelse($products as $product)
            <article class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                <a href="{{ route('resident.marketplace.show', $product) }}" class="block focus-visible:outline-2 focus-visible:outline-forest-500">
                    <div class="relative aspect-[4/3] overflow-hidden bg-forest-50"><img src="{{ $product->image_path ? asset('storage/'.$product->image_path) : asset('image/umkm.jpg') }}" alt="{{ $product->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy"><span class="absolute left-2 top-2 rounded-full bg-white/95 px-2 py-1 text-[9px] font-bold text-forest-800 sm:text-[10px]">{{ \App\Models\Product::CATEGORIES[$product->category] ?? 'Produk lokal' }}</span></div>
                    <div class="p-3 sm:p-4"><h3 class="line-clamp-2 min-h-10 text-sm font-extrabold leading-5 text-forest-900">{{ $product->title }}</h3><p class="mt-1 text-[11px] text-slate-500">{{ $product->umkm->name }}</p><p class="mt-3 text-sm font-extrabold text-forest-800">{{ $product->price === null ? 'Tanya harga' : 'Rp '.number_format($product->price, 0, ',', '.') }} <span class="text-[10px] font-semibold text-slate-500">/ {{ $product->unit }}</span></p><span class="mt-3 inline-flex min-h-10 items-center gap-1.5 text-xs font-extrabold text-forest-700">Lihat & pesan <x-icon name="arrow" class="size-4"/></span></div>
                </a>
            </article>
            @empty
            <div class="col-span-full overflow-hidden rounded-2xl border border-slate-200 bg-white sm:flex"><img src="{{ asset('image/umkm.jpg') }}" alt="Warga Desa Cipakat" class="h-36 w-full object-cover sm:h-auto sm:w-56"><div class="p-5"><p class="font-extrabold text-forest-900">Produk belum ditemukan</p><p class="mt-1 text-sm text-slate-500">Coba kata kunci atau kategori lain. Produk UMKM akan tampil di sini setelah dipublikasikan.</p></div></div>
            @endforelse
        </div>
        <div class="mt-5">{{ $products->links() }}</div>
    </section>
</div>
@endsection
