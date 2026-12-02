@php
    $localHour = now('Asia/Jakarta')->hour;
    $greeting = match (true) {
        $localHour >= 4 && $localHour < 11 => 'Wilujeng enjing',
        $localHour >= 11 && $localHour < 15 => 'Wilujeng siang',
        $localHour >= 15 && $localHour < 18 => 'Wilujeng sonten',
        default => 'Wilujeng wengi',
    };
@endphp

<aside class="mobile-welcome sm:hidden" aria-label="Salam selamat datang">
    <div class="container-site flex items-center gap-3 py-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-white/15 text-sun-400"><x-icon name="sun" class="size-5"/></span>
        <div class="min-w-0"><p class="truncate text-sm font-extrabold text-white">{{ $greeting }}, {{ auth()->check() ? auth()->user()->name : 'Wargi Cipakat' }}!</p><p class="truncate text-xs text-white/75">{{ auth()->check() ? 'Informasi dan layanan Desa Cipakat ada di sini.' : 'Selamat datang. Ada yang bisa kami bantu hari ini?' }}</p></div>
    </div>
</aside>
