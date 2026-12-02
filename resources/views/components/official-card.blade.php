@props(['official', 'leaderDefaultImage' => 'image/prangkat/kepala desa.jpeg', 'leaderDefaultAlt' => 'Dokumentasi Kepala Desa Cipakat bersama perangkat'])
<article data-depth-card {{ $attributes->class('panel depth-card flex h-full flex-col') }}>
    <div class="relative mb-5 overflow-hidden rounded-xl bg-forest-50">
        <a href="{{ route('public.show', ['pemerintah', $official->id]) }}" class="block focus-visible:outline-2 focus-visible:outline-forest-500" aria-label="Lihat profil {{ $official->name }}">
        @if($official->photo_path)
            <img src="{{ asset('storage/'.$official->photo_path) }}" alt="Foto {{ $official->name }}" class="aspect-[4/3] w-full object-cover object-top" loading="lazy">
        @elseif(mb_strtolower($official->position) === 'kepala desa')
            <img src="{{ str_starts_with($leaderDefaultImage, 'image/') ? asset($leaderDefaultImage) : asset('storage/'.$leaderDefaultImage) }}" alt="{{ $leaderDefaultAlt }}" class="aspect-[4/3] w-full object-cover object-center" loading="lazy">
        @else
            <div class="relative grid aspect-[4/3] place-items-center overflow-hidden bg-gradient-to-br from-forest-100 via-white to-sun-400/25 text-5xl font-extrabold text-forest-700"><span class="absolute -right-8 -top-10 size-40 rounded-full bg-forest-500/10"></span><span class="relative grid size-24 place-items-center rounded-[2rem] border border-white bg-white/80 shadow-lg"><x-icon name="building" class="size-10"/></span><span class="absolute bottom-3 rounded-full bg-white/90 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-forest-700">Pemerintah Desa</span></div>
        @endif
        </a>
        @if($official->availability && $official->availability_date?->isToday())
            <span class="absolute bottom-3 left-3 rounded-full bg-white px-3 py-1.5 text-xs font-bold text-forest-800">{{ \App\Models\VillageOfficial::AVAILABILITY[$official->availability] ?? 'Status belum tersedia' }}</span>
        @endif
    </div>
    <p class="text-xs font-bold uppercase tracking-wider text-forest-500">{{ $official->position }}</p>
    <h2 class="mt-2 text-xl font-extrabold text-forest-900">{{ $official->name }}</h2>
    <p class="mt-3 grow text-sm leading-6 text-slate-600">{{ $official->duties ?: 'Informasi tugas sedang dilengkapi oleh pemerintah desa.' }}</p>
    <a href="{{ route('public.show', ['pemerintah', $official->id]) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-forest-700">Kenali perangkat desa <x-icon name="arrow" class="size-4"/></a>
</article>

