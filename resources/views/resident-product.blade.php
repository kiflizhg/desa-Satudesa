@extends('layouts.workspace')
@section('title', $product->title.' — Belanja Desa')
@section('heading', 'Detail produk')
@section('workspace')
<div class="mx-auto max-w-3xl space-y-5">
    <a class="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-forest-700" href="{{ route('resident.marketplace') }}"><x-icon name="arrow" class="size-4 rotate-180"/>Kembali ke Belanja Desa</a>
    <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <img src="{{ $product->image_path ? asset('storage/'.$product->image_path) : asset('image/umkm.jpg') }}" alt="{{ $product->title }}" class="aspect-[16/10] w-full bg-forest-50 object-cover sm:aspect-[2/1]">
        <div class="grid gap-6 p-5 sm:p-7 md:grid-cols-[1fr_.9fr]">
            <div><span class="badge">{{ \App\Models\Product::CATEGORIES[$product->category] ?? 'Produk lokal' }}</span><h2 class="mt-3 text-2xl font-extrabold text-forest-900">{{ $product->title }}</h2><p class="mt-2 text-sm leading-6 text-slate-600">{{ $product->description ?: 'Produk pilihan dari usaha warga Desa Cipakat.' }}</p><div class="mt-5 rounded-2xl bg-forest-50 p-4"><p class="text-xs font-bold text-slate-500">Dijual oleh</p><p class="mt-1 font-extrabold text-forest-900">{{ $product->umkm->name }}</p><p class="mt-2 text-xs text-slate-600">Stok tersedia: {{ $product->stock }} {{ $product->unit }}</p></div></div>
            <div><p class="text-2xl font-extrabold text-forest-800">{{ $product->price === null ? 'Tanya harga' : 'Rp '.number_format($product->price, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-500">/ {{ $product->unit }}</span></p>
                @if($product->stock > 0 && $product->price !== null)
                <form class="mt-4 grid gap-3 rounded-2xl border border-slate-200 p-4" method="POST" action="{{ route('orders.store', $product) }}">@csrf<h3 class="font-extrabold text-forest-900">Pesan produk</h3><label class="grid gap-1 text-xs font-bold text-slate-700">Jumlah<input class="field min-h-11" name="quantity" type="number" min="1" max="100" value="1" required></label><label class="grid gap-1 text-xs font-bold text-slate-700">Cara menerima<select class="field min-h-11" name="payment_method" required><option value="cash_on_delivery">Bayar saat barang diterima</option><option value="bank_transfer">Transfer manual</option><option value="pickup">Ambil di tempat</option></select></label><label class="grid gap-1 text-xs font-bold text-slate-700">Nama penerima<input class="field min-h-11" name="customer_name" value="{{ auth()->user()->name }}" required></label><label class="grid gap-1 text-xs font-bold text-slate-700">Nomor telepon<input class="field min-h-11" name="customer_phone" value="{{ auth()->user()->phone }}" required></label><label class="grid gap-1 text-xs font-bold text-slate-700">Alamat pengiriman / pengambilan<textarea class="field" name="delivery_address" rows="2" required>{{ auth()->user()->address }}</textarea></label><button class="btn-primary min-h-12 gap-2"><x-icon name="bag" class="size-4"/>Kirim pesanan</button></form>
                @else
                <p class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">{{ $product->stock < 1 ? 'Stok produk sedang habis.' : 'Hubungi penjual untuk informasi harga.' }}</p>
                @endif
            </div>
        </div>
    </article>
</div>
@endsection
