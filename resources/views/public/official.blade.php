@extends('layouts.app')
@section('title', $official->name.' — Pemerintah Desa Cipakat')
@section('content')
<section class="container-site py-12">
<a class="text-sm font-bold text-forest-600" href="{{ route('public.index','pemerintah') }}">← Pemerintah Desa</a>
<div class="mt-8 grid items-start gap-8 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
<x-official-card :official="$official" :leader-default-image="$siteSettings['leader_default_image']" :leader-default-alt="$siteSettings['leader_default_alt']"/>
<div class="panel"><p class="section-kicker">Hadir untuk melayani</p><h1 class="mt-3 text-3xl font-extrabold">{{ $official->name }}</h1><p class="mt-2 text-lg text-forest-600">{{ $official->position }}</p>
<h2 class="mt-8 font-bold">Tugas & tanggung jawab</h2><p class="mt-3 whitespace-pre-line leading-7 text-slate-600">{{ $official->duties ?: 'Informasi tugas sedang dilengkapi.' }}</p>
@if($official->unit)<p class="mt-6 text-sm">Unit: <b>{{ \App\Models\VillageOfficial::UNITS[$official->unit] ?? $official->unit }}</b></p>@endif
<div class="mt-8 rounded-xl bg-forest-50 p-5"><h2 class="font-bold">Informasi layanan hari ini</h2><p class="mt-2 text-sm text-slate-600">{{ $official->availability && $official->availability_date?->isToday() ? (\App\Models\VillageOfficial::AVAILABILITY[$official->availability] ?? 'Belum diperbarui') : 'Status layanan hari ini belum diperbarui. Hubungi kantor desa untuk memastikan jadwal.' }}</p></div>
<div class="mt-6 flex flex-wrap gap-3"><a class="btn-primary" href="{{ route('public.index','pelayanan') }}">Lihat pelayanan</a><a class="btn-secondary" href="{{ route('public.index','struktur') }}">Struktur pemerintahan</a></div></div>
</div></section>
@endsection

