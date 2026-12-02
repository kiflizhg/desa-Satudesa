@php
if (auth()->check()) {
    $user = auth()->user();
    $navigation = match ($user->role) {
        'warga' => [
            ['label' => 'Beranda', 'icon' => 'home', 'url' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
            ['label' => 'Belanja', 'icon' => 'bag', 'url' => route('marketplace.index'), 'active' => request()->routeIs('marketplace.index')],
            ['label' => 'Pelayanan', 'icon' => 'service', 'url' => route('services.index'), 'active' => request()->routeIs('services.index')],
            ['label' => 'Laporan saya', 'icon' => 'message', 'url' => route('reports.index'), 'active' => request()->routeIs('reports.*')],
            ['label' => 'Profil akun', 'icon' => 'users', 'url' => route('profile.edit'), 'active' => request()->routeIs('profile.*')],
        ],
        'admin_utama' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'url' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
            ['label' => 'Akun warga', 'icon' => 'users', 'url' => route('accounts.index', ['kategori' => 'warga']), 'active' => request()->routeIs('accounts.*')],
            ['label' => 'Konten situs', 'icon' => 'image', 'url' => route('cms.index'), 'active' => request()->routeIs('cms.*')],
            ['label' => 'Laporan', 'icon' => 'message', 'url' => route('reports.index'), 'active' => request()->routeIs('reports.*')],
            ['label' => 'Situs publik', 'icon' => 'building', 'url' => route('public.home'), 'active' => request()->routeIs('public.home')],
        ],
        'admin_umkm' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'url' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
            ['label' => 'Kelola UMKM', 'icon' => 'store', 'url' => route('umkm-admin.index'), 'active' => request()->routeIs('umkm-admin.*')],
            ['label' => 'Laporan saya', 'icon' => 'message', 'url' => route('reports.index'), 'active' => request()->routeIs('reports.*')],
            ['label' => 'Notifikasi', 'icon' => 'bell', 'url' => route('notifications.index'), 'active' => request()->routeIs('notifications.*')],
            ['label' => 'Situs publik', 'icon' => 'building', 'url' => route('public.home'), 'active' => request()->routeIs('public.home')],
        ],
        'sekdes' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'url' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
            ['label' => 'Semua laporan', 'icon' => 'message', 'url' => route('reports.index'), 'active' => request()->routeIs('reports.*')],
            ['label' => 'Kategori laporan', 'icon' => 'file', 'url' => route('report-categories.index'), 'active' => request()->routeIs('report-categories.*')],
            ['label' => 'Notifikasi', 'icon' => 'bell', 'url' => route('notifications.index'), 'active' => request()->routeIs('notifications.*')],
            ['label' => 'Situs publik', 'icon' => 'building', 'url' => route('public.home'), 'active' => request()->routeIs('public.home')],
        ],
        default => [
            ['label' => 'Dashboard tugas', 'icon' => 'home', 'url' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
            ['label' => 'Tugas saya', 'icon' => 'file', 'url' => route('assignments.index'), 'active' => request()->routeIs('assignments.*')],
            ['label' => 'Notifikasi', 'icon' => 'bell', 'url' => route('notifications.index'), 'active' => request()->routeIs('notifications.*')],
            ['label' => 'Profil akun', 'icon' => 'users', 'url' => route('profile.edit'), 'active' => request()->routeIs('profile.*')],
            ['label' => 'Situs publik', 'icon' => 'building', 'url' => route('public.home'), 'active' => request()->routeIs('public.home')],
        ],
    };
} else {
    $navigation = [
    ['label' => 'Home', 'icon' => 'home', 'url' => route('home'), 'active' => request()->routeIs('home')],
    ['label' => 'Berita', 'icon' => 'news', 'url' => route('public.index', 'berita'), 'active' => (request()->routeIs('public.index', 'public.show') && request()->route('section') === 'berita')],
    ['label' => 'Profil Desa', 'icon' => 'building', 'url' => route('public.profile'), 'active' => request()->routeIs('public.profile') || (request()->routeIs('public.topic') && request()->route('topic') !== 'aspirasi') || (request()->routeIs('public.index', 'public.show') && in_array(request()->route('section'), ['profil', 'pemerintah', 'struktur']))],
    ['label' => 'Belanja Desa', 'icon' => 'store', 'url' => route('marketplace.index'), 'active' => request()->routeIs('marketplace.index') || (request()->routeIs('public.index', 'public.show') && in_array(request()->route('section'), ['produk', 'umkm']))],
    ['label' => 'Pelayanan', 'icon' => 'service', 'url' => route('services.index'), 'active' => request()->routeIs('services.index') || (request()->routeIs('public.index', 'public.show') && request()->route('section') === 'pelayanan')],
    ['label' => 'Aspirasi', 'icon' => 'message', 'url' => route('aspirasi.index'), 'active' => request()->routeIs('aspirasi.index') || (request()->routeIs('submissions.create') && request('type') === 'aspirasi')],
    ];
    $navigation[0]['label'] = $siteSettings['nav_home'] === 'Home' ? 'Beranda' : $siteSettings['nav_home'];
    $navigation[2]['label'] = $siteSettings['nav_profile'];
    $navigation[3]['label'] = $siteSettings['nav_marketplace'];
    $navigation[4]['label'] = $siteSettings['nav_services'];
    $navigation[5]['label'] = $siteSettings['nav_aspirations'];
}
@endphp
<a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-white focus:p-4">Lewati navigasi</a>
<header class="sticky top-0 z-50 border-b border-slate-200 bg-white shadow-sm">
    <div class="container-site flex min-h-[76px] items-center gap-4 py-3">
        <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="flex shrink-0 items-center gap-3" aria-label="SatuDesa — Desa Cipakat, beranda">
            <img src="{{ $siteSettings['brand_logo'] ? (str_starts_with($siteSettings['brand_logo'], 'image/') ? asset($siteSettings['brand_logo']) : asset('storage/'.$siteSettings['brand_logo'])) : asset('image/logo.jpeg') }}" alt="Lambang {{ $footerProfile?->name ?? 'Desa Cipakat' }}" class="size-12 rounded-full border border-slate-200 object-cover">
            <span><strong class="block text-lg leading-tight text-forest-900">{{ $siteSettings['brand_title'] }}</strong><span class="text-[10px] font-bold uppercase tracking-[.15em] text-slate-500">{{ $siteSettings['brand_subtitle'] }}</span></span>
        </a>

        <button type="button" data-menu-button aria-controls="site-navigation" aria-expanded="false" class="ml-auto grid size-11 shrink-0 place-items-center rounded-xl border border-slate-200 text-forest-800 lg:hidden" aria-label="Buka menu navigasi">
            <x-icon name="menu" data-menu-open-icon class="size-5"/>
            <x-icon name="close" data-menu-close-icon class="hidden size-5"/>
        </button>

        <nav id="site-navigation" data-mobile-menu class="absolute inset-x-0 top-full hidden max-h-[calc(100dvh-5rem)] overflow-y-auto border-b border-slate-200 bg-white shadow-xl lg:static lg:ml-auto lg:block lg:max-h-none lg:overflow-visible lg:border-0 lg:bg-transparent lg:shadow-none" aria-label="Navigasi utama">
            <div class="container-site flex flex-col gap-1 py-4 lg:w-auto lg:flex-row lg:items-center lg:gap-1 lg:py-0">
                @foreach($navigation as $item)
                    <a href="{{ $item['url'] }}" class="inline-flex items-center gap-2 rounded-xl px-4 py-3 text-sm font-bold transition hover:bg-forest-50 hover:text-forest-800 focus-visible:outline-2 focus-visible:outline-forest-500 {{ $item['active'] ? 'bg-forest-50 text-forest-800' : 'text-slate-600' }}" @if($item['active']) aria-current="page" @endif><x-icon :name="$item['icon']" class="size-4"/><span>{{ $item['label'] }}</span></a>
                @endforeach

        @guest<form role="search" action="{{ route('public.search') }}" method="GET" class="mt-2 flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-1 lg:hidden">
                    <label for="site-search-mobile" class="sr-only">Cari informasi Desa Cipakat</label>
                    <input id="site-search-mobile" name="q" type="search" maxlength="100" value="{{ request()->routeIs('public.search') ? request('q') : '' }}" placeholder="Cari informasi desa…" class="min-w-0 flex-1 bg-transparent px-3 py-2 text-sm outline-none">
                    <button class="grid size-9 shrink-0 place-items-center rounded-lg text-forest-700 hover:bg-forest-100" aria-label="Cari"><x-icon name="search" class="size-5"/></button>
                </form>@endguest

                <div class="mt-3 flex flex-wrap gap-2 border-t border-slate-100 pt-4 sm:hidden">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-secondary"><x-icon name="home" class="size-4"/>Buka dashboard</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-primary"><x-icon name="logout" class="size-4"/>Keluar</button></form>
                    @else
                        <a href="{{ route('login') }}" class="btn-secondary">Login</a><a href="{{ route('register') }}" class="btn-primary">Daftar Warga</a>
                    @endauth
                </div>
            </div>
        </nav>

        @guest<form role="search" action="{{ route('public.search') }}" method="GET" class="hidden min-w-40 max-w-56 flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-1 xl:flex">
            <label for="site-search" class="sr-only">Cari informasi Desa Cipakat</label>
            <input id="site-search" name="q" type="search" maxlength="100" value="{{ request()->routeIs('public.search') ? request('q') : '' }}" placeholder="Cari informasi…" class="min-w-0 flex-1 bg-transparent px-3 py-2 text-sm outline-none">
            <button class="grid size-9 shrink-0 place-items-center rounded-lg text-forest-700 hover:bg-forest-100" aria-label="Cari"><x-icon name="search" class="size-5"/></button>
        </form>@endguest

        <div class="hidden shrink-0 items-center gap-2 sm:flex">
            @auth
                <a href="{{ route('dashboard') }}" class="btn-secondary"><x-icon name="home" class="size-4"/>Dashboard</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-secondary"><x-icon name="logout" class="size-4"/>Keluar</button></form>
            @else
                <a href="{{ route('login') }}" class="text-sm font-bold text-forest-700">Login</a>
                <a href="{{ route('register') }}" class="btn-primary">Daftar</a>
            @endauth
        </div>
    </div>
</header>
