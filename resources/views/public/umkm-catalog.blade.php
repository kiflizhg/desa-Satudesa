@php
    $showBusinesses = $section === 'umkm';
    $catalogHeading = $showBusinesses
        ? ($siteSettings['umkm_banner_title'] ?? 'Usaha warga Desa Cipakat')
        : ($siteSettings['umkm_marketplace_title'] ?? 'Produk dan jasa warga Desa Cipakat');
    $catalogDescription = $showBusinesses
        ? ($siteSettings['umkm_banner_description'] ?? 'Kenali usaha warga yang sudah diperiksa dan disetujui Admin UMKM.')
        : ($siteSettings['umkm_marketplace_description'] ?? 'Produk dan jasa yang telah diterbitkan oleh pemilik usaha setelah disetujui Admin UMKM.');
@endphp
<section class="relative isolate overflow-hidden border-b border-forest-100 bg-gradient-to-br from-forest-50 via-white to-emerald-50 py-12 sm:py-16">
    <div class="pointer-events-none absolute -right-16 -top-24 -z-10 size-72 rounded-full bg-emerald-200/40 blur-3xl"></div>
    <div class="container-site">
        <p class="section-kicker">{{ $profile?->name ?? 'Desa Cipakat' }} · Belanja Desa</p>
        <h1 class="section-title mt-3">{{ $catalogHeading }}</h1>
        <p class="mt-4 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">{{ $catalogDescription }}</p>
        <div class="mt-7 flex flex-wrap gap-2" aria-label="Pilih katalog">
            <a href="{{ route('public.index', 'umkm') }}" @class(['rounded-full px-4 py-2 text-sm font-bold transition', 'bg-forest-800 text-white shadow-md' => $showBusinesses, 'border border-forest-100 bg-white text-forest-800 hover:bg-forest-50' => ! $showBusinesses])>Usaha warga</a>
            <a href="{{ route('public.index', 'produk') }}" @class(['rounded-full px-4 py-2 text-sm font-bold transition', 'bg-forest-800 text-white shadow-md' => ! $showBusinesses, 'border border-forest-100 bg-white text-forest-800 hover:bg-forest-50' => $showBusinesses])>Produk dan jasa</a>
        </div>
    </div>
</section>

<section class="container-site space-y-7 py-8 sm:py-10">
    <div class="grid gap-3 sm:grid-cols-2">
        <article data-reveal class="rounded-2xl border border-forest-100 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Usaha disetujui</p>
            <p class="mt-2 text-3xl font-extrabold text-forest-900">{{ number_format($catalogStats['businesses'] ?? 0) }}</p>
            <p class="mt-1 text-xs text-slate-500">Data langsung dari pendaftaran usaha yang disetujui Admin UMKM.</p>
        </article>
        <article data-reveal class="rounded-2xl border border-forest-100 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Produk dan jasa diterbitkan</p>
            <p class="mt-2 text-3xl font-extrabold text-forest-900">{{ number_format($catalogStats['products'] ?? 0) }}</p>
            <p class="mt-1 text-xs text-slate-500">Hanya produk yang sudah diterbitkan dan berasal dari usaha yang disetujui.</p>
        </article>
    </div>

    <form method="GET" action="{{ route('public.index', $section) }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:grid-cols-[minmax(0,1fr)_14rem_auto] sm:p-4" role="search">
        <label class="sr-only" for="catalog-search">Cari usaha, produk, jenis, atau jasa</label>
        <input id="catalog-search" class="field" type="search" name="q" value="{{ request('q') }}" placeholder="Cari usaha, produk, jenis, atau jasa">
        <label class="sr-only" for="catalog-category">Pilih jenis usaha</label>
        <select id="catalog-category" class="field" name="category">
            <option value="">Semua jenis usaha</option>
            @foreach($catalogCategories as $category)
                <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button class="btn-primary min-h-11 gap-2"><x-icon name="search" class="size-4"/>Cari</button>
    </form>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><p class="section-kicker">Data katalog aktual</p><h2 class="mt-1 text-xl font-extrabold text-forest-900">{{ $showBusinesses ? 'Usaha yang disetujui' : 'Produk dan jasa yang diterbitkan' }}</h2></div>
        <span class="rounded-full bg-forest-50 px-3 py-1.5 text-xs font-bold text-forest-800">{{ $records->total() }} data ditemukan</span>
    </div>

    @if($records->count())
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($records as $item)
                @if($showBusinesses)
                    <article data-depth-card data-reveal class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:border-forest-200 hover:shadow-xl">
                        @if($item->cover?->path)
                            <img class="aspect-[16/10] w-full object-cover transition duration-500 group-hover:scale-[1.02]" src="{{ asset('storage/'.$item->cover->path) }}" alt="{{ $item->cover->alt_text ?? $item->name }}" loading="lazy">
                        @else
                            <div class="grid aspect-[16/10] place-items-center bg-gradient-to-br from-forest-50 via-white to-emerald-100 text-forest-600"><x-icon name="store" class="size-12 transition duration-300 group-hover:scale-110"/></div>
                        @endif
                        <div class="flex flex-1 flex-col p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="rounded-full bg-forest-50 px-3 py-1 text-xs font-bold text-forest-800">{{ $item->category?->name ?? 'Jenis usaha belum dipilih' }}</span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800"><span class="size-1.5 rounded-full bg-emerald-600"></span>Disetujui Admin UMKM</span>
                            </div>
                            <h3 class="mt-4 text-lg font-extrabold text-forest-900"><a href="{{ route('public.show', ['umkm', $item->id]) }}" class="focus-visible:outline-2 focus-visible:outline-forest-600">{{ $item->name }}</a></h3>
                            <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $item->description }}</p>
                            <div class="mt-4 grid gap-2 border-t border-slate-100 pt-4 text-xs text-slate-600">
                                @if($item->address)<p class="flex gap-2"><x-icon name="pin" class="size-4 shrink-0 text-forest-700"/><span>{{ $item->address }}</span></p>@endif
                                <p class="flex gap-2"><x-icon name="bag" class="size-4 shrink-0 text-forest-700"/><span>{{ $item->products_count }} produk/jasa yang sudah diterbitkan</span></p>
                                <p><span class="font-bold text-slate-700">Sertifikasi:</span> Belum tercatat dalam data usaha.</p>
                            </div>
                            <a class="mt-5 inline-flex min-h-11 items-center gap-2 font-bold text-forest-700 transition group-hover:gap-3" href="{{ route('public.show', ['umkm', $item->id]) }}">Lihat profil usaha <x-icon name="arrow" class="size-4"/></a>
                        </div>
                    </article>
                @else
                    <article data-depth-card data-reveal class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:border-forest-200 hover:shadow-xl">
                        @if($item->media?->path)
                            <img class="aspect-[16/10] w-full object-cover transition duration-500 group-hover:scale-[1.02]" src="{{ asset('storage/'.$item->media->path) }}" alt="{{ $item->media->alt_text ?? $item->title }}" loading="lazy">
                        @else
                            <div class="grid aspect-[16/10] place-items-center bg-gradient-to-br from-amber-50 via-white to-forest-50 text-forest-600"><x-icon name="bag" class="size-12 transition duration-300 group-hover:scale-110"/></div>
                        @endif
                        <div class="flex flex-1 flex-col p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2"><span class="rounded-full bg-forest-50 px-3 py-1 text-xs font-bold text-forest-800">{{ $item->category?->name ?? 'Produk/jasa' }}</span><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">Diterbitkan</span></div>
                            <h3 class="mt-4 text-lg font-extrabold text-forest-900"><a href="{{ route('public.show', ['produk', $item->id]) }}">{{ $item->title }}</a></h3>
                            <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $item->description ?: 'Informasi produk belum ditambahkan oleh pemilik usaha.' }}</p>
                            <p class="mt-4 text-xl font-extrabold text-forest-800">Rp {{ number_format($item->price, 0, ',', '.') }} <span class="text-sm font-semibold text-slate-500">/ {{ $item->unit }}</span></p>
                            <div class="mt-4 border-t border-slate-100 pt-4 text-xs text-slate-600"><p class="font-bold text-forest-900">{{ $item->business?->name }}</p><p class="mt-1">{{ $item->business?->category?->name ?? 'Jenis usaha belum dipilih' }}</p><p class="mt-2"><span class="font-bold text-slate-700">Sertifikasi:</span> Belum tercatat dalam data usaha.</p></div>
                            <div class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                @if($item->stock > 0)<span class="text-xs font-semibold text-emerald-700">Stok tersedia: {{ $item->stock }} {{ $item->unit }}</span>@else<span class="text-xs font-semibold text-amber-800">Stok sedang habis</span>@endif
                                <a class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-forest-800 px-4 py-2 text-sm font-bold text-white transition hover:bg-forest-700 group-hover:gap-3" href="{{ route('public.show', ['produk', $item->id]) }}">{{ $item->stock > 0 ? 'Lihat & beli' : 'Lihat detail' }} <x-icon name="arrow" class="size-4"/></a>
                            </div>
                        </div>
                    </article>
                @endif
            @endforeach
        </div>
        @if(method_exists($records, 'links'))<div>{{ $records->links() }}</div>@endif
    @else
        <div class="rounded-3xl border border-dashed border-forest-200 bg-gradient-to-br from-white to-forest-50 px-5 py-10 text-center sm:px-10 sm:py-14">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-white text-forest-700 shadow-sm"><x-icon :name="$showBusinesses ? 'store' : 'bag'" class="size-7"/></span>
            <h3 class="mt-5 text-lg font-extrabold text-forest-900">{{ $showBusinesses ? 'Belum ada usaha disetujui yang dapat ditampilkan' : 'Belum ada produk atau jasa yang diterbitkan' }}</h3>
            <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-600">{{ $showBusinesses ? 'Usaha akan tampil di sini setelah pemilik mengajukan data yang sebenarnya dan Admin UMKM menyetujuinya.' : 'Produk dan jasa akan tampil di sini setelah ditambahkan oleh pemilik UMKM yang disetujui dan diterbitkan oleh Admin UMKM.' }}</p>
            @if(request()->filled('q') || request()->filled('category'))<a class="btn-secondary mt-5" href="{{ route('public.index', $section) }}">Hapus pencarian</a>@endif
        </div>
    @endif

    <aside data-reveal class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950 sm:p-5"><b>Informasi persetujuan dan sertifikasi</b><p class="mt-1">Status usaha dan publikasi mengikuti data yang tercatat di sistem. Data sertifikasi hanya akan ditampilkan jika pemilik mengirimkannya dan Admin UMKM mencatat hasil pemeriksaannya.</p></aside>
</section>
