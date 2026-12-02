<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Ruang kerja pengelolaan SatuDesa Cipakat.">
    <title>@yield('title', trim($__env->yieldContent('heading', 'Ruang kerja')).' — SatuDesa')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4f7f5] antialiased">
    <div class="{{ auth()->user()->role === 'warga' ? 'min-h-screen' : 'min-h-screen xl:grid xl:grid-cols-[272px_minmax(0,1fr)]' }}">
        @if(auth()->user()->role !== 'warga')
        <aside class="border-b border-slate-200 bg-white xl:sticky xl:top-0 xl:h-screen xl:overflow-y-auto xl:border-b-0 xl:border-r">
            <div class="flex items-center justify-between gap-4 px-5 py-4 xl:px-6 xl:py-7">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3"><span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-2xl bg-forest-800 text-white">@if(!empty($siteSettings['brand_logo']))<img src="{{ str_starts_with($siteSettings['brand_logo'], 'cms/') ? asset('storage/'.$siteSettings['brand_logo']) : asset($siteSettings['brand_logo']) }}" alt="Logo Desa Cipakat" class="size-full object-contain">@else<x-icon name="building" class="size-6"/>@endif</span><span class="min-w-0"><strong class="block truncate text-base font-extrabold text-forest-900">{{ $siteSettings['brand_title'] ?? 'SatuDesa' }}</strong><span class="mt-0.5 block truncate text-[11px] font-semibold text-slate-500">{{ $siteSettings['brand_subtitle'] ?? 'RUANG PENGELOLAAN' }}</span></span></a>
                <span class="hidden rounded-full bg-forest-50 px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-forest-700 xl:inline-flex">{{ \App\Models\User::ROLES[auth()->user()->role] ?? 'Pengguna' }}</span>
            </div>
            <nav aria-label="Navigasi ruang kerja" class="workspace-nav grid grid-cols-2 gap-1 px-3 pb-3 sm:grid-cols-3 xl:flex xl:flex-col xl:grid-cols-1 xl:overflow-visible xl:px-4 xl:pb-6">
                <a class="workspace-link" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><x-icon name="home" class="size-4"/>Ringkasan</a>
                @if(auth()->user()->canUseSystemMessages())<a class="workspace-link" href="{{ route('system-messages.index') }}"><x-icon name="message" class="size-4"/>Koordinasi sistem</a>@endif
                @if(auth()->user()->managesAccounts())
                    <p class="hidden px-3 pb-1 pt-5 text-[10px] font-extrabold uppercase tracking-[.16em] text-slate-400 xl:block">Layanan utama</p>
                    <a class="workspace-link" href="{{ route('accounts.index', ['kategori' => 'warga']) }}"><x-icon name="users" class="size-4"/>Manajemen akun</a>
                    <a class="workspace-link" href="{{ route('reports.index') }}"><x-icon name="message" class="size-4"/>Laporan ke Sekdes</a>
                    <a class="workspace-link" href="{{ route('cms.index') }}"><x-icon name="image" class="size-4"/>Kelola website</a>
                    <p class="hidden px-3 pb-1 pt-5 text-[10px] font-extrabold uppercase tracking-[.16em] text-slate-400 xl:block">Pengaturan</p>
                    <a class="workspace-link" href="{{ route('roles.index') }}"><x-icon name="shield" class="size-4"/>Hak akses</a>
                    <a class="workspace-link" href="{{ route('departments.index') }}"><x-icon name="building" class="size-4"/>Bidang perangkat</a>
                @elseif(auth()->user()->managesUmkm())
                    <p class="hidden px-3 pb-1 pt-5 text-[10px] font-extrabold uppercase tracking-[.16em] text-slate-400 xl:block">Pusat UMKM</p>
                    <a class="workspace-link" href="{{ route('umkm-admin.index') }}"><x-icon name="store" class="size-4"/>Pendaftaran usaha</a>
                    <a class="workspace-link" href="{{ route('umkm-admin.messages.index') }}"><x-icon name="message" class="size-4"/>Pesan dari warga</a>
                    <a class="workspace-link" href="{{ route('umkm-orders.index') }}"><x-icon name="file" class="size-4"/>Pesanan dan penjualan</a>
                    <a class="workspace-link" href="{{ route('reports.index') }}"><x-icon name="message" class="size-4"/>Laporan ke Sekdes</a>
                @else
                    @if(auth()->user()->hasPermission('products.own.manage'))<a class="workspace-link" href="{{ route('umkm-orders.index') }}"><x-icon name="file" class="size-4"/>Pesanan dan penjualan</a>@endif
                    @if(auth()->user()->hasRole('sekdes'))
                        <p class="hidden px-3 pb-1 pt-5 text-[10px] font-extrabold uppercase tracking-[.16em] text-slate-400 xl:block">Pusat koordinasi</p>
                        <a class="workspace-link" href="{{ route('reports.index') }}" @if(request()->routeIs('reports.*') || request()->routeIs('report-categories.*')) aria-current="page" @endif><x-icon name="message" class="size-4"/>Pusat laporan</a>
                    @endif
                    @if(auth()->user()->hasPermission('assignments.view_own'))<a class="workspace-link" href="{{ route('assignments.index') }}"><x-icon name="message" class="size-4"/>Tugas disposisi</a>@endif
                    @if(auth()->user()->hasRole('perangkat') && auth()->user()->hasPermission('reports.create'))<a class="workspace-link" href="{{ route('reports.index') }}"><x-icon name="file" class="size-4"/>Laporan ke Sekdes</a>@endif
                @endif
                <div class="my-2 hidden border-t border-slate-100 xl:block"></div>
                <a class="workspace-link" href="{{ route('profile.edit') }}"><x-icon name="users" class="size-4"/>Profil akun</a>
                <a class="workspace-link" href="{{ route('public.home') }}"><x-icon name="building" class="size-4"/>Lihat situs publik</a>
            </nav>
            <div class="hidden px-5 pb-6 xl:block"><div class="rounded-2xl bg-forest-50 p-4"><p class="text-xs font-bold text-forest-900">{{ auth()->user()->name }}</p><p class="mt-1 truncate text-[11px] text-slate-500">{{ auth()->user()->email }}</p><form class="mt-3" method="POST" action="{{ route('logout') }}">@csrf<button class="text-xs font-bold text-forest-700">Keluar dari akun →</button></form></div></div>
        </aside>
        @endif
        <div class="min-w-0">
            <header class="sticky top-0 z-20 flex min-h-[76px] items-center justify-between gap-4 border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-9">
                <div class="min-w-0"><p class="text-[10px] font-extrabold uppercase tracking-[.16em] text-forest-600">Ruang {{ \App\Models\User::ROLES[auth()->user()->role] ?? 'Pengguna' }}</p><h1 class="mt-1 truncate text-lg font-extrabold text-forest-900 sm:text-xl">@yield('heading', 'Ringkasan')</h1></div>
                @if(auth()->user()->role === 'warga')
                <nav class="hidden min-w-0 items-center gap-0.5 lg:flex" aria-label="Navigasi ruang warga">
                    @foreach([['Beranda','home',route('dashboard'),request()->routeIs('dashboard')],['Belanja','store',route('marketplace.index'),request()->routeIs('marketplace.index')],['Usaha','store',route('umkms.index'),request()->routeIs('umkms.*') || request()->routeIs('umkm.messages.*')],['Pesanan','file',route('umkm-orders.index'),request()->routeIs('umkm-orders.*')],['Pelayanan','service',route('services.index'),request()->routeIs('services.index')],['Laporan','message',route('reports.index'),request()->routeIs('reports.*')],['Akun','users',route('profile.edit'),request()->routeIs('profile.*')]] as [$label,$icon,$url,$active])
                    <a href="{{ $url }}" class="inline-flex items-center gap-1.5 rounded-xl px-2 py-2.5 text-[11px] font-bold xl:gap-2 xl:px-3 xl:text-xs {{ $active ? 'bg-forest-50 text-forest-800' : 'text-slate-600 hover:bg-slate-50' }}" @if($active) aria-current="page" @endif><x-icon name="{{ $icon }}" class="size-4"/><span>{{ $label }}</span></a>
                    @endforeach
                </nav>
                @endif
                <div class="flex shrink-0 items-center gap-2"><a class="relative grid size-11 place-items-center rounded-xl border border-slate-200 text-forest-700 hover:bg-forest-50" href="{{ route('notifications.index') }}" aria-label="Notifikasi"><x-icon name="bell" class="size-5"/>@if(auth()->user()->unreadNotifications()->exists())<span class="absolute right-2 top-2 size-2 rounded-full bg-red-500" aria-label="Notifikasi belum dibaca"></span>@endif</a><div class="hidden text-right sm:block"><p class="max-w-44 truncate text-xs font-bold text-slate-700">{{ auth()->user()->name }}</p><p class="text-[10px] text-slate-500">{{ \App\Models\User::ROLES[auth()->user()->role] ?? 'Pengguna' }}</p></div><form class="xl:hidden" method="POST" action="{{ route('logout') }}">@csrf<button class="min-h-11 rounded-xl border border-slate-200 px-3 text-xs font-bold">Keluar</button></form></div>
            </header>
            <main id="konten-utama" class="mx-auto w-full max-w-[1600px] px-4 py-5 pb-24 sm:px-6 sm:py-8 lg:px-9 lg:pb-8">
                @if(session('success'))<p role="status" aria-live="polite" class="sr-only" data-swal-success>{{ session('success') }}</p>@endif
                @if($errors->any())<div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"><p class="font-bold">Periksa kembali isian Anda.</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                @yield('content')
            </main>
        </div>
    </div>
    @if(auth()->user()->role === 'warga')
    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-2 pb-[env(safe-area-inset-bottom)] pt-2 shadow-[0_-8px_24px_rgba(15,23,42,.08)] backdrop-blur lg:hidden" aria-label="Navigasi cepat warga">
        <div class="mx-auto grid max-w-2xl grid-cols-6">
            @foreach([['Beranda','home',route('dashboard'),request()->routeIs('dashboard')],['Belanja','store',route('marketplace.index'),request()->routeIs('marketplace.index')],['Usaha','store',route('umkms.index'),request()->routeIs('umkms.*') || request()->routeIs('umkm.messages.*')],['Pesanan','file',route('umkm-orders.index'),request()->routeIs('umkm-orders.*')],['Laporan','message',route('reports.index'),request()->routeIs('reports.*')],['Akun','users',route('profile.edit'),request()->routeIs('profile.*')]] as [$label,$icon,$url,$active])
                <a href="{{ $url }}" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[10px] font-bold {{ $active ? 'text-forest-800' : 'text-slate-500' }}" @if($active) aria-current="page" @endif><x-icon :name="$icon" class="size-5"/><span>{{ $label }}</span></a>
            @endforeach
        </div>
    </nav>
    @endif
</body>
</html>
