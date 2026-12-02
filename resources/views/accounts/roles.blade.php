@extends('layouts.workspace')
@section('heading', 'Hak akses pengguna')
@section('workspace')
<div class="grid gap-6">
    <section class="relative isolate overflow-hidden rounded-3xl bg-forest-900 p-6 text-white shadow-lg sm:p-8"><div class="absolute inset-y-0 right-0 -z-10 w-2/3 bg-gradient-to-l from-sun-400/20 to-transparent"></div><p class="text-xs font-extrabold uppercase tracking-[.18em] text-sun-400">Pengaturan sistem</p><h2 class="mt-3 text-2xl font-extrabold sm:text-3xl">Peran dan hak akses</h2><p class="mt-2 max-w-3xl text-sm leading-6 text-white/75">Lihat batas tugas setiap pengguna. Hak inti dikunci sesuai tugasnya; hanya akses CMS Sekdes yang dapat diatur Admin Utama dari halaman ini.</p></section>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($roles as $role)
            @php
                $roleStyle = match ($role->slug) {
                    'admin_utama' => ['icon' => 'shield', 'tone' => 'from-emerald-50 to-white', 'label' => 'Pengelola sistem'],
                    'admin_umkm' => ['icon' => 'store', 'tone' => 'from-amber-50 to-white', 'label' => 'Pengelola UMKM'],
                    'sekdes' => ['icon' => 'file', 'tone' => 'from-sky-50 to-white', 'label' => 'Pusat koordinasi'],
                    'perangkat' => ['icon' => 'building', 'tone' => 'from-violet-50 to-white', 'label' => 'Pelaksana bidang'],
                    default => ['icon' => 'users', 'tone' => 'from-slate-50 to-white', 'label' => 'Pengguna layanan'],
                };
                $moduleLabels = ['accounts' => 'Akun dan warga', 'residents' => 'Akun dan warga', 'officials' => 'Perangkat desa', 'roles' => 'Hak akses', 'cms' => 'Konten desa', 'reports' => 'Laporan desa', 'assignments' => 'Penugasan', 'umkm' => 'UMKM', 'products' => 'Produk'];
            @endphp
            <section class="group rounded-3xl border border-slate-200 bg-gradient-to-br {{ $roleStyle['tone'] }} p-5 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-forest-200 hover:shadow-lg sm:p-6">
                <div class="flex items-start gap-4"><span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-white text-forest-800 shadow-sm ring-1 ring-slate-100"><x-icon :name="$roleStyle['icon']" class="size-5"/></span><div class="min-w-0"><p class="text-xs font-extrabold uppercase tracking-wider text-forest-700">{{ $roleStyle['label'] }}</p><h3 class="mt-1 text-lg font-extrabold text-forest-950">{{ $role->name }}</h3><p class="mt-1 text-sm leading-5 text-slate-600">{{ $role->description ?: 'Akses diberikan sesuai tanggung jawab pengguna.' }}</p></div></div>
                <div class="mt-5 space-y-4">
                    @forelse($role->permissions->groupBy('module') as $module => $permissions)
                        <div><h4 class="mb-2 text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $moduleLabels[$module] ?? \Illuminate\Support\Str::headline($module) }}</h4><ul class="grid gap-2">@foreach($permissions as $permission)<li class="flex items-start gap-2 rounded-xl border border-white/80 bg-white/75 px-3 py-2.5 text-sm text-slate-700 shadow-sm"><span class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700" aria-hidden="true">✓</span><span>{{ $permission->name }}</span></li>@endforeach</ul></div>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-white/60 p-3 text-sm text-slate-500">Belum ada hak akses khusus.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    <form method="POST" action="{{ route('roles.secretary-cms.update') }}" class="panel grid gap-5 border-forest-100 bg-white sm:grid-cols-[1fr_auto] sm:items-center">
        @csrf @method('PATCH')
        <div><p class="section-kicker">Pengaturan tambahan</p><h2 class="mt-1 text-lg font-extrabold text-forest-900">Akses konten untuk Sekdes</h2><p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">Jika diaktifkan, Sekdes dapat mengelola berita, pengumuman, halaman, dan informasi desa. Akses akun dan UMKM tetap sesuai peran masing-masing.</p><label class="mt-4 inline-flex items-center gap-3 text-sm font-semibold text-slate-700"><input type="hidden" name="enabled" value="0"><input class="size-5 accent-forest-700" type="checkbox" name="enabled" value="1" @checked($secretaryCanManageCms)> Beri Sekdes akses mengelola konten desa</label></div>
        <button class="btn-primary">Simpan pengaturan</button>
    </form>
</div>
@endsection
