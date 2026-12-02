@extends('layouts.workspace')
@section('title', 'Ruang Warga — SatuDesa')
@section('heading', 'Beranda')
@section('workspace')
@if($user->role === 'warga')
<div class="space-y-7">
    <section class="relative isolate min-h-48 overflow-hidden rounded-[1.75rem] bg-forest-900 text-white shadow-xl shadow-forest-900/15 sm:min-h-56">
        <img src="{{ asset('image/banner.jpg') }}" alt="Kantor Desa Cipakat" class="absolute inset-0 -z-20 h-full w-full object-cover object-center" fetchpriority="high">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-forest-950/90 via-forest-900/65 to-forest-900/10"></div>
        <div class="flex min-h-48 max-w-lg flex-col justify-end p-5 sm:min-h-56 sm:p-7">
            <p class="text-[11px] font-extrabold uppercase tracking-[.18em] text-sun-400">CERITA WARGA CIPAKAT</p>
            <h2 class="mt-2 text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl">Urus kebutuhan desa, lebih dekat.</h2>
            <p class="mt-2 max-w-sm text-sm leading-5 text-white/85">Belanja produk tetangga, urus layanan, dan sampaikan kebutuhanmu dari satu tempat.</p>
        </div>
    </section>

    <section aria-label="Ringkasan laporan" class="grid grid-cols-3 overflow-hidden rounded-2xl border border-forest-100 bg-gradient-to-r from-forest-50 via-white to-sun-400/10 shadow-sm">
        @foreach([['Laporan', $total], ['Diproses', $processing], ['Selesai', $completed]] as [$label, $value])
        <div class="px-3 py-3 text-center {{ $loop->first ? '' : 'border-l border-slate-100' }}"><p class="text-xl font-extrabold text-forest-900 sm:text-2xl">{{ $value }}</p><p class="mt-1 text-[11px] font-semibold text-slate-500 sm:text-xs">{{ $label }}</p></div>
        @endforeach
    </section>

    <section>
        <div class="mb-3"><p class="section-kicker">Pilih alurmu</p><h2 class="mt-1 text-lg font-extrabold text-forest-900">Mulai dari yang kamu butuhkan</h2></div>
        <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
            @foreach([
                ['Belanja Desa', 'Temukan produk buatan warga.', route('marketplace.index'), 'bag', 'from-amber-100 via-orange-50 to-white', 'text-amber-800'],
                ['Pelayanan desa', 'Ajukan surat dan layanan.', route('services.index'), 'service', 'from-emerald-100 via-green-50 to-white', 'text-emerald-800'],
                ['Pengaduan & aspirasi', 'Sampaikan ide atau kendala kepada Sekdes.', route('reports.create'), 'message', 'from-rose-100 via-pink-50 to-white', 'text-rose-800'],
                ['Daftar UMKM', 'Kenalkan usaha ke warga.', route('umkms.index'), 'building', 'from-violet-100 via-purple-50 to-white', 'text-violet-800'],
            ] as [$label, $description, $url, $icon, $surface, $iconColor])
            <a data-depth-card href="{{ $url }}" class="group flex min-h-36 justify-between rounded-2xl border border-white/90 bg-gradient-to-br {{ $surface }} p-4 shadow-[0_8px_24px_rgba(18,63,37,.08)] transition duration-200 hover:-translate-y-1 hover:shadow-xl focus-visible:outline-2 focus-visible:outline-forest-500 {{ $loop->first ? 'col-span-2 min-h-32 flex-row items-center gap-4 p-5 sm:min-h-36 sm:p-6 md:col-span-3 lg:col-span-2' : 'flex-col' }}">
                <span class="grid shrink-0 place-items-center rounded-2xl bg-white/90 shadow-[0_8px_18px_rgba(15,23,42,.12)] ring-1 ring-black/5 {{ $loop->first ? 'size-14' : 'size-12' }} {{ $iconColor }}"><x-icon :name="$icon" class="{{ $loop->first ? 'size-7' : 'size-6' }}"/></span>
                <span class="{{ $loop->first ? 'min-w-0 flex-1' : 'mt-4' }}"><span class="block text-sm font-extrabold text-forest-900 sm:text-base">{{ $label }}</span><span class="mt-1 block text-[11px] leading-4 text-slate-600 sm:text-xs sm:leading-5">{{ $description }}</span></span>
                <span class="inline-flex min-h-10 items-center gap-1.5 text-xs font-extrabold text-forest-700 {{ $loop->first ? 'shrink-0' : 'mt-3' }}">Buka <x-icon name="arrow" class="size-4"/></span>
            </a>
            @endforeach
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 px-4 py-4 sm:px-5"><h2 class="text-sm font-extrabold text-forest-900">Laporan terbaru</h2><a class="text-xs font-bold text-forest-700" href="{{ route('reports.index') }}">Semua laporan</a></div>
        <div class="divide-y divide-slate-100 px-4 sm:px-5">
            @forelse($reports as $report)
            <a href="{{ route('reports.show', $report) }}" class="flex min-h-16 items-center justify-between gap-3 py-3"><span class="min-w-0"><span class="block truncate text-sm font-bold text-slate-800">{{ $report->title }}</span><span class="mt-1 block text-[11px] text-slate-500">{{ $report->category->name }} · {{ $report->reference_number }}</span></span><span class="badge shrink-0">{{ \App\Models\Report::STATUS_LABELS[$report->status] ?? $report->status }}</span></a>
            @empty
            <p class="py-5 text-sm text-slate-500">Belum ada laporan.</p>
            @endforelse
        </div>
    </section>
</div>
@endif
@endsection


