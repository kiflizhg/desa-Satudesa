<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Portal resmi Desa Cipakat untuk informasi, pelayanan, dan partisipasi warga.">
    <title>@yield('title', 'SatuDesa Cipakat')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
    <x-site-header/>
    <x-welcome-greeting/>

    <main id="konten-utama" tabindex="-1">
        @if(session('success'))<div role="status" class="container-site mt-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900">{{ session('success') }}</div>@endif
        @if($errors->any())<div role="alert" class="container-site mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"><p class="font-bold">Periksa kembali isian Anda.</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="pb-24 lg:pb-0">@yield('content')</div>
    </main>

    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-2 pb-[env(safe-area-inset-bottom)] pt-2 shadow-[0_-8px_24px_rgba(15,23,42,.08)] backdrop-blur lg:hidden" aria-label="Navigasi cepat">
        <div class="mx-auto grid max-w-xl {{ auth()->check() && auth()->user()->hasRole('warga') ? 'grid-cols-5' : 'grid-cols-4' }}">
            @php($quickNavigation = match (auth()->check() ? auth()->user()->role : 'guest') {
                'warga' => [['Beranda','home',route('dashboard'),request()->routeIs('dashboard')],['Belanja','store',route('marketplace.index'),request()->routeIs('marketplace.index')],['Pesanan','file',route('umkm-orders.index'),request()->routeIs('umkm-orders.*')],['Laporan','message',route('reports.index'),request()->routeIs('reports.*')],['Profil','users',route('profile.edit'),request()->routeIs('profile.*')]],
                'perangkat' => [['Dashboard','home',route('dashboard'),request()->routeIs('dashboard')],['Tugas','file',route('assignments.index'),request()->routeIs('assignments.*')],['Notifikasi','bell',route('notifications.index'),request()->routeIs('notifications.*')],['Profil','users',route('profile.edit'),request()->routeIs('profile.*')]],
                'admin_utama' => [['Dashboard','home',route('dashboard'),request()->routeIs('dashboard')],['Akun','users',route('accounts.index', ['kategori' => 'warga']),request()->routeIs('accounts.*')],['Konten','image',route('cms.index'),request()->routeIs('cms.*')],['Laporan','message',route('reports.index'),request()->routeIs('reports.*')]],
                'admin_umkm' => [['Dashboard','home',route('dashboard'),request()->routeIs('dashboard')],['UMKM','store',route('umkm-admin.index'),request()->routeIs('umkm-admin.*')],['Laporan','message',route('reports.index'),request()->routeIs('reports.*')],['Notifikasi','bell',route('notifications.index'),request()->routeIs('notifications.*')]],
                'sekdes' => [['Dashboard','home',route('dashboard'),request()->routeIs('dashboard')],['Laporan','message',route('reports.index'),request()->routeIs('reports.*')],['Kategori','file',route('report-categories.index'),request()->routeIs('report-categories.*')],['Notifikasi','bell',route('notifications.index'),request()->routeIs('notifications.*')]],
                default => [['Beranda','home',route('home'),request()->routeIs('home')],['Berita','news',route('public.index','berita'),request()->routeIs('public.index','public.show') && request()->route('section') === 'berita'],['Belanja','store',route('marketplace.index'),request()->routeIs('marketplace.index') || (request()->routeIs('public.index','public.show') && request()->route('section') === 'produk')],['Masuk','users',route('login'),request()->routeIs('login','register')]],
            })
            @foreach($quickNavigation as [$label,$icon,$url,$active])
                <a href="{{ $url }}" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[10px] font-bold {{ $active ? 'text-forest-800' : 'text-slate-500' }}" @if($active) aria-current="page" @endif><x-icon :name="$icon" class="size-5"/><span>{{ $label }}</span></a>
            @endforeach
        </div>
    </nav>

    <footer class="bg-forest-900 py-12 text-forest-100">
        <div class="container-site grid gap-10 md:grid-cols-[1.4fr_1fr_1fr]">
            <div><p class="text-xl font-extrabold text-white">{{ $footerProfile?->name ?? 'SatuDesa Cipakat' }}</p><p class="mt-3 max-w-md text-sm leading-6 text-forest-100/70">{{ $siteSettings['footer_description'] }}</p></div>
            <div><p class="text-xs font-extrabold tracking-widest text-sun-400">{{ $siteSettings['footer_contact_title'] }}</p><p class="mt-3 text-sm leading-7 text-forest-100/70">{{ $footerProfile?->address ?? 'Desa Cipakat, Kecamatan Singaparna' }}<br>{{ $footerProfile?->phone ?? 'Telepon belum tersedia' }}<br>{{ $footerProfile?->email ?? 'Email belum tersedia' }}@if($footerProfile?->office_hours)<br>{{ $footerProfile->office_hours }}@endif</p></div>
            <div><p class="text-xs font-extrabold tracking-widest text-sun-400">{{ $siteSettings['footer_services_title'] }}</p><div class="mt-3 grid gap-2 text-sm text-forest-100/70"><a href="{{ route('public.home') }}#pelayanan">{{ $siteSettings['footer_link_service'] }}</a><a href="{{ route('public.home') }}#aspirasi">{{ $siteSettings['footer_link_aspiration'] }}</a><a href="{{ route('public.home') }}#pengaduan">{{ $siteSettings['footer_link_report'] }}</a></div><p class="mt-6 text-xs font-extrabold tracking-widest text-sun-400">MEDIA SOSIAL</p><div class="mt-3 flex flex-wrap gap-3">@foreach(['Facebook' => 'social_facebook', 'Instagram' => 'social_instagram', 'YouTube' => 'social_youtube', 'TikTok' => 'social_tiktok'] as $label => $key)@if(filled($siteSettings[$key] ?? null))<a href="{{ $siteSettings[$key] }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>@endif @endforeach</div></div>
        </div>
        <div class="container-site mt-10 border-t border-white/10 pt-6 text-xs text-forest-100/50">© {{ date('Y') }} Pemerintah Desa Cipakat. {{ $siteSettings['footer_copyright'] }}</div>
    </footer>
</body>
</html>
