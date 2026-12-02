<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Status akun warga Desa Cipakat.">
    <title>@yield('title', 'Status akun — SatuDesa')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4f7f5] antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="container-site flex min-h-20 items-center justify-between gap-4">
            <a class="flex items-center gap-3" href="{{ route('accounts.status') }}" aria-label="Status akun warga">
                <span class="grid size-11 place-items-center rounded-2xl bg-forest-800 text-white"><x-icon name="building" class="size-6"/></span>
                <span><strong class="block text-base font-extrabold text-forest-900">SatuDesa</strong><span class="text-xs text-slate-500">Desa Cipakat</span></span>
            </a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-secondary inline-flex items-center gap-2"><x-icon name="logout" class="size-4"/>Keluar</button></form>
        </div>
    </header>
    <main id="konten-utama" class="container-site flex min-h-[calc(100vh-5rem)] items-center justify-center py-10">
        @yield('content')
    </main>
</body>
</html>
