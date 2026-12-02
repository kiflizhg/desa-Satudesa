@extends('layouts.app')
@section('title', ($record->title ?? $record->name).' — SatuDesa')
@section('content')
<article class="container-site py-12"><div class="mx-auto max-w-3xl"><a class="text-sm font-bold text-forest-600" href="{{ route('public.index', $section) }}">← Kembali ke daftar</a><h1 class="my-6 text-3xl font-extrabold sm:text-4xl">{{ $record->title ?? $record->name }}</h1><div class="panel grid gap-6">
@foreach($fields as $field=>$label)
@php($value = $record->{$field})
@if($value !== null && $value !== '' && !in_array($field, ['name','title']))
@if(in_array($field, ['image_path','photo_path','logo_path']))<img src="{{ asset('storage/'.$value) }}" class="w-full rounded-xl" alt="{{ $record->title ?? $record->name }}">
@else<div><h2 class="mb-2 text-xs font-bold uppercase tracking-wider text-forest-500">{{ $label }}</h2>
@if(is_array($value))<ul class="list-inside list-disc space-y-2">@foreach($value as $item)<li>{{ $item }}</li>@endforeach</ul>
@elseif($value instanceof \DateTimeInterface)<p>{{ $value->format('d M Y H:i') }}</p>
@elseif(in_array($field, ['budget', 'price']))<p>Rp {{ number_format($value, 0, ',', '.') }}</p>
@elseif($field === 'fee')<p>{{ $value === 0 ? 'Gratis' : 'Rp '.number_format($value, 0, ',', '.') }}</p>
@elseif($field === 'category' && $section === 'produk')<p>{{ \App\Models\Product::CATEGORIES[$value] ?? $value }}</p>
@else<p class="whitespace-pre-line leading-7 text-slate-700">{{ $value }}{{ $field === 'progress' ? '%' : '' }}</p>@endif
</div>@endif
@endif
@endforeach
@if($section === 'produk' && $record->price === null)<p class="rounded-xl bg-forest-50 p-4 text-sm">Hubungi penjual untuk informasi harga dan ketersediaan produk.</p>@endif
@if($section === 'produk' && $record->umkm?->status === 'approved')
<div class="rounded-xl bg-forest-50 p-4"><p class="text-sm font-bold">Stok tersedia: {{ $record->stock }} {{ $record->unit }}</p><p class="mt-1 text-xs text-slate-500">Dijual oleh {{ $record->umkm->name }}</p></div>
@if($record->stock > 0 && auth()->check() && auth()->user()->role === 'warga')
<form class="grid gap-4 rounded-2xl border border-slate-200 p-5" method="POST" action="{{ route('orders.store', $record) }}">@csrf<h2 class="font-bold">Pesan produk ini</h2><x-field name="quantity" label="Jumlah" type="number" :value="1"/><x-field name="payment_method" label="Cara pembayaran / penerimaan" type="select" :options="['cash_on_delivery'=>'Bayar saat barang diterima','bank_transfer'=>'Transfer manual','pickup'=>'Ambil di tempat']"/><x-field name="customer_name" label="Nama penerima" :value="auth()->user()->name"/><x-field name="customer_phone" label="Nomor telepon" :value="auth()->user()->phone"/><x-field name="delivery_address" label="Alamat pengiriman / pengambilan" :value="auth()->user()->address"/><x-field name="customer_note" label="Catatan untuk penjual" type="textarea" :required="false"/><button class="btn-primary justify-self-start">Kirim pesanan</button></form>
@elseif($record->stock < 1)<p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Stok produk sedang habis.</p>
@elseif(!auth()->check())<a class="btn-primary justify-self-start" href="{{ route('login') }}">Masuk untuk memesan</a>
@endif
@endif
@if($section === 'pelayanan')
@if($record->fee === null)<p class="rounded-xl bg-forest-50 p-4 text-sm">Informasi biaya belum tersedia. Hubungi pemerintah desa untuk memastikan biaya pelayanan.</p>@endif
<a class="btn-primary justify-self-start" href="{{ route('public.index', 'pelayanan') }}">Kembali ke informasi layanan</a>@endif
@if(in_array($section, ['produk', 'umkm']) && $record->phone)
@php($whatsAppNumber = preg_replace('/\D+/', '', $record->phone))
@if(str_starts_with($whatsAppNumber, '0')) @php($whatsAppNumber = '62'.substr($whatsAppNumber, 1)) @endif
<a class="btn-primary justify-self-start" href="https://wa.me/{{ $whatsAppNumber }}?text={{ rawurlencode('Halo, saya ingin bertanya tentang '.($record->title ?? $record->name).' dari Belanja Desa Cipakat.') }}" target="_blank" rel="noopener noreferrer">Hubungi penjual via WhatsApp ↗</a>
@endif
</div></div></article>
@endsection
