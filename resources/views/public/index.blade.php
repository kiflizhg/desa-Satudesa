@extends('layouts.app')
@section('title', $label.' — SatuDesa Cipakat')
@section('content')
@php($sectionTitle = match($section) { 'produk' => $siteSettings['umkm_marketplace_title'], 'umkm' => $siteSettings['umkm_banner_title'], 'pelayanan' => $siteSettings['services_page_title'], 'pembangunan' => $siteSettings['development_page_title'], default => $label })
@php($sectionDescription = match($section) { 'produk' => $siteSettings['umkm_marketplace_description'], 'umkm' => $siteSettings['umkm_banner_description'], 'pelayanan' => $siteSettings['services_page_description'], 'pembangunan' => $siteSettings['development_page_description'], default => match($section) { 'pemerintah' => 'Kenali perangkat desa, bidang tugas, dan informasi layanan untuk membantu kebutuhan Anda.', 'lembaga' => 'Ruang kolaborasi masyarakat. Temukan profil, program kerja, serta kegiatan lembaga di Desa Cipakat.', default => 'Informasi desa yang mudah ditemukan, dibaca, dan diakses oleh seluruh warga.' } })
<section class="border-b border-forest-100 bg-forest-50 py-12 sm:py-16">
    <div class="container-site">
        <p class="section-kicker">{{ $siteSettings['public_page_kicker'] }}</p>
        <h1 class="section-title mt-3">{{ $sectionTitle }}</h1>
        <p class="mt-5 max-w-2xl leading-7 text-slate-600">{{ $sectionDescription }}</p>
        @if(in_array($section, ['pelayanan', 'umkm', 'produk', 'pembangunan']))
            @php($sectionBanner = match($section) { 'pelayanan' => [$siteSettings['services_banner'], $siteSettings['services_banner_alt']], 'umkm' => [$siteSettings['umkm_banner_image'], $siteSettings['umkm_banner_alt']], 'produk' => [$siteSettings['umkm_marketplace_banner'], $siteSettings['umkm_marketplace_banner_alt']], default => [$siteSettings['development_banner'], $siteSettings['development_banner_alt']] })
            <img src="{{ str_starts_with($sectionBanner[0], 'image/') ? asset($sectionBanner[0]) : asset('storage/'.$sectionBanner[0]) }}" alt="{{ $sectionBanner[1] }}" class="mt-8 max-h-80 w-full rounded-2xl object-cover object-center shadow-lg" loading="lazy">
        @endif
        @if($section === 'pemerintah')<a href="{{ route('public.index','struktur') }}" class="btn-primary mt-6">Lihat struktur pemerintahan →</a>@endif
        @if($section === 'pelayanan')<a href="{{ route('submissions.index') }}" class="btn-secondary mt-6">Pantau pengajuan saya</a>@endif
        @if($section === 'umkm')<a href="{{ route('public.index','produk') }}" class="btn-secondary mt-6">Lihat katalog produk desa →</a>@endif
        @if($section === 'produk')<a href="{{ route('public.index','umkm') }}" class="btn-secondary mt-6 gap-2"><x-icon name="store" class="size-4"/>Jelajahi toko UMKM</a>@endif
    </div>
</section>
<section id="daftar-informasi" class="container-site scroll-mt-48 py-10">
    @if($section === 'pelayanan')
    <div class="mb-8 rounded-2xl border border-forest-100 bg-forest-50 p-5 sm:p-6">
        <p class="section-kicker">Alur pelayanan warga</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            @foreach([['Pilih layanan','Baca persyaratan dan estimasi waktu','service'],['Lengkapi pengajuan','Siapkan berkas lalu kirim dari akun warga','news'],['Pantau status','Lihat perkembangan permohonan Anda','message']] as [$step,$description,$icon])
            <div class="flex items-start gap-3 rounded-xl bg-white p-4"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-forest-50 text-forest-700"><x-icon :name="$icon" class="size-5"/></span><span><b class="block text-sm text-forest-900">{{ $loop->iteration }}. {{ $step }}</b><small class="mt-1 block leading-5 text-slate-500">{{ $description }}</small></span></div>
            @endforeach
        </div>
    </div>
    @endif
    @if(in_array($section, ['lembaga', 'produk', 'umkm']))
    <nav aria-label="{{ in_array($section, ['produk', 'umkm']) ? 'Kategori produk dan UMKM' : 'Kategori lembaga' }}" class="{{ in_array($section, ['produk', 'umkm']) ? 'swipe-row -mx-4 mb-6 flex snap-x gap-2 overflow-x-auto px-4 pb-3 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0' : 'mb-6 flex flex-wrap gap-2' }}">
        @if(in_array($section, ['produk', 'umkm']))
        <a href="{{ route('public.index',$section) }}" class="{{ !request('category') ? 'btn-primary' : 'btn-secondary' }} shrink-0 snap-start">{{ $section === 'umkm' ? 'Semua UMKM' : 'Semua produk' }}</a>
        @foreach($categories as $key=>$name)<a href="{{ route('public.index',['section'=>$section,'category'=>$key]) }}" class="{{ request('category') === $key ? 'btn-primary' : 'btn-secondary' }} shrink-0 snap-start" @if(request('category') === $key) aria-current="page" @endif>{{ $section === 'produk' ? $name : \Illuminate\Support\Str::headline($name) }}</a>@endforeach
        @else
        <a href="{{ route('public.index','lembaga') }}" class="{{ !request('category') ? 'btn-primary' : 'btn-secondary' }}">Semua lembaga</a>
        @foreach(\App\Models\Institution::CATEGORIES as $key=>$name)<a href="{{ route('public.index',['section'=>'lembaga','category'=>$key]) }}" class="{{ request('category') === $key ? 'btn-primary' : 'btn-secondary' }}" @if(request('category') === $key) aria-current="page" @endif>{{ $name }}</a>@endforeach
        @endif
    </nav>
    @endif
    <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <form class="flex w-full max-w-xl gap-3" method="GET">
            @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
            <label class="sr-only" for="q">Cari informasi</label><input class="field" id="q" name="q" value="{{ request('q') }}" placeholder="Cari {{ strtolower($label) }}…" maxlength="100"><button class="btn-primary">Cari</button>
        </form>
        <p class="text-sm text-slate-500">{{ $records->total() }} informasi tersedia</p>
    </div>
    <div class="grid items-stretch {{ $section === 'produk' ? 'grid-cols-2 gap-3 sm:gap-5' : 'gap-5' }} md:grid-cols-2 lg:grid-cols-3">
        @forelse($records as $record)
            @if($section === 'pemerintah')
                <x-official-card :official="$record" :leader-default-image="$siteSettings['leader_default_image']" :leader-default-alt="$siteSettings['leader_default_alt']"/>
            @elseif($section === 'pelayanan')
                <article class="panel flex flex-col">
                    <span class="mb-5 grid size-11 place-items-center rounded-xl bg-forest-50 text-sm font-extrabold text-forest-600">{{ str_pad($loop->iteration,2,'0',STR_PAD_LEFT) }}</span>
                    <h2 class="text-xl font-bold">{{ $record->name }}</h2><p class="mt-3 text-sm leading-6 text-slate-600">{{ $record->description }}</p>
                    <h3 class="mt-5 text-xs font-bold uppercase tracking-wider text-forest-500">Persyaratan</h3><ul class="mt-3 list-inside list-disc space-y-2 text-sm text-slate-600">@foreach($record->requirements ?? [] as $requirement)<li>{{ $requirement }}</li>@endforeach</ul>
                    <dl class="my-5 grid gap-3 border-t border-slate-100 pt-5 text-sm"><div class="flex justify-between gap-3"><dt class="text-slate-500">Estimasi proses</dt><dd class="font-bold">{{ $record->processing_time }}</dd></div><div class="flex justify-between gap-3"><dt class="text-slate-500">Biaya</dt><dd class="font-bold">{{ $record->fee === null ? 'Belum diinformasikan' : ($record->fee === 0 ? 'Gratis' : 'Rp '.number_format($record->fee,0,',','.')) }}</dd></div></dl>
                    @if($record->fee_note)<p class="mb-5 text-xs leading-5 text-slate-500">{{ $record->fee_note }}</p>@endif
                    <div class="mt-auto flex flex-wrap gap-3"><a class="btn-primary" href="{{ route('public.show',[$section,$record->id]) }}">Lihat detail layanan</a></div>
                </article>
            @elseif($section === 'pembangunan')
                <article class="panel flex flex-col">
                    @if($record->image_path)<img class="mb-5 aspect-video w-full rounded-xl object-cover" src="{{ asset('storage/'.$record->image_path) }}" alt="Dokumentasi {{ $record->title }}" loading="lazy">@endif
                    <div class="flex justify-between gap-3"><span class="badge">{{ ucfirst($record->status) }}</span><span class="text-sm font-bold text-slate-500">{{ $record->year }}</span></div>
                    <h2 class="mt-4 text-xl font-bold">{{ $record->title }}</h2><p class="mt-2 text-sm text-slate-500">{{ $record->location }}</p><p class="mt-3 grow text-sm leading-6 text-slate-600">{{ \Illuminate\Support\Str::limit($record->description,140) }}</p>
                    <div class="mt-5"><div class="mb-2 flex justify-between text-sm font-bold"><span>Progres kegiatan</span><span>{{ $record->progress }}%</span></div><progress value="{{ $record->progress }}" max="100" aria-label="Progres {{ $record->title }}" class="w-full accent-green-700">{{ $record->progress }}%</progress></div>
                    <p class="my-5 flex justify-between gap-3 border-t border-slate-100 pt-4 text-sm"><span class="text-slate-500">Anggaran publik</span><b>Rp {{ number_format($record->budget,0,',','.') }}</b></p>
                    <a class="btn-secondary" href="{{ route('public.show',[$section,$record->id]) }}">Lihat kegiatan & dokumentasi →</a>
                </article>
            @else
                @php($contactNumber = preg_replace('/\D+/', '', $record->phone ?? ''))
                @if(str_starts_with($contactNumber, '0')) @php($contactNumber = '62'.substr($contactNumber, 1)) @endif
                <article class="{{ $section === 'produk' ? 'flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl' : 'flex flex-col gap-3' }}">
                <a class="{{ $section === 'produk' ? 'group flex grow flex-col focus-visible:outline-2 focus-visible:outline-forest-500' : 'panel flex grow flex-col transition hover:border-forest-500 hover:shadow-lg focus-visible:outline-2 focus-visible:outline-forest-500' }}" href="{{ route('public.show', [$section, $record->id]) }}">
                    @if($record->image_path ?? $record->photo_path ?? $record->logo_path)
                        <img class="{{ $section === 'produk' ? 'aspect-[4/3] w-full object-cover' : 'mb-4 h-44 w-full rounded-xl '.($section === 'lembaga' ? 'bg-forest-50 object-contain p-5' : 'object-cover') }}" src="{{ asset('storage/'.($record->image_path ?? $record->photo_path ?? $record->logo_path)) }}" alt="{{ $record->title ?? $record->name }}" loading="lazy">
                    @elseif($section === 'produk')
                        <div class="grid aspect-[4/3] w-full place-items-center bg-gradient-to-br from-forest-50 via-white to-sun-400/30 text-forest-700"><span class="grid size-20 place-items-center rounded-3xl bg-white shadow-lg"><x-icon name="store" class="size-10"/></span></div>
                    @elseif($section === 'umkm')
                        <div class="mb-4 grid h-44 place-items-center rounded-xl bg-gradient-to-br from-forest-50 via-white to-sun-400/25 text-forest-700"><span class="grid size-16 place-items-center rounded-2xl bg-white shadow"><x-icon name="store" class="size-8"/></span></div>
                    @endif
                    <div class="{{ $section === 'produk' ? 'flex grow flex-col p-4 sm:p-5' : '' }}">
                    @if(in_array($section, ['lembaga', 'produk', 'umkm']))<p class="mb-2 text-xs font-extrabold uppercase tracking-wider text-forest-600">{{ $section === 'lembaga' ? (\App\Models\Institution::CATEGORIES[$record->category] ?? 'Lembaga Desa') : ($section === 'produk' ? (\App\Models\Product::CATEGORIES[$record->category] ?? 'Produk Desa') : \Illuminate\Support\Str::headline($record->category)) }}</p>@endif
                    <h2 class="text-lg font-extrabold text-forest-900">{{ $record->title ?? $record->name }}</h2><p class="mt-2 grow text-sm leading-6 text-slate-600">{{ \Illuminate\Support\Str::limit($record->excerpt ?? $record->description ?? $record->position, 140) }}</p>
                    @if($section === 'produk')<p class="mt-4 text-xl font-extrabold text-forest-800">{{ $record->price === null ? 'Tanya harga' : 'Rp '.number_format($record->price, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-500">/ {{ $record->unit }}</span></p><div class="mt-3 flex items-center gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500"><x-icon name="users" class="size-4 text-forest-600"/><span>{{ $record->seller_name }}</span></div>@endif
                    @if($section === 'umkm')<p class="mt-4 text-xs leading-5 text-slate-500">{{ $record->owner_name }} · {{ $record->address }}</p>@endif
                    @if($section === 'lembaga')<p class="mt-4 text-xs text-slate-500">Ketua: {{ $record->chairperson }} · {{ count($record->programs ?? []) }} program kerja</p>@endif
                    @if($section === 'agenda')<p class="mt-4 text-sm font-semibold text-forest-600">{{ $record->starts_at->format('d M Y · H:i') }} WIB<br>{{ $record->location }}</p>@endif
                    <p class="mt-4 inline-flex items-center gap-2 text-sm font-extrabold text-forest-700">{{ in_array($section, ['produk','umkm']) ? 'Lihat detail' : ($section === 'lembaga' ? 'Kenali lembaga' : 'Baca selengkapnya') }} <x-icon name="arrow" class="size-4"/></p>
                    </div>
                </a>
                @if(in_array($section, ['produk', 'umkm']) && $contactNumber !== '')<a class="btn-primary m-3 mt-0 gap-2 sm:m-4 sm:mt-0" href="https://wa.me/{{ $contactNumber }}?text={{ rawurlencode('Halo, saya ingin bertanya tentang '.($record->title ?? $record->name).' dari Belanja Desa Cipakat.') }}" target="_blank" rel="noopener noreferrer"><x-icon name="message" class="size-4"/>Hubungi penjual via WhatsApp</a>@endif
                </article>
            @endif
        @empty
            <div class="panel col-span-full py-14 text-center"><h2 class="text-lg font-bold">{{ $section === 'produk' ? 'Produk sedang disiapkan' : 'Informasi belum tersedia' }}</h2><p class="mt-3 text-sm text-slate-500">Data {{ strtolower($label) }} untuk pilihan ini sedang dilengkapi.</p>@if($section === 'produk')<a class="btn-primary mt-5" href="{{ route('public.index','umkm') }}">Jelajahi toko UMKM</a>@else<a class="btn-secondary mt-5" href="{{ route('public.index',$section) }}">Lihat semua</a>@endif</div>
        @endforelse
    </div>
    <div class="mt-8">{{ $records->links() }}</div>
</section>
@endsection
