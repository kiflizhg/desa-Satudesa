@extends('layouts.app')
@section('title', 'Pencarian — SatuDesa Cipakat')
@section('content')
<section class="container-site py-12"><p class="section-kicker">Pencarian informasi publik</p><h1 class="section-title mt-3">{{ $term === '' ? 'Apa yang ingin Anda temukan?' : 'Hasil pencarian' }}</h1>
@if($term !== '')<p class="mt-5 text-slate-500">Informasi untuk “{{ $term }}”.</p>@endif
@php($hasResults = false)
@foreach($results as $section=>$group)
@if($group['records']->isNotEmpty())
@php($hasResults = true)
<section class="mt-10"><div class="mb-5 flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl font-bold">{{ $group['label'] }}</h2><a class="text-sm font-bold text-forest-600" href="{{ route('public.index',['section'=>$section,'q'=>$term]) }}">Lihat semua hasil →</a></div><div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
@foreach($group['records'] as $record)<a class="panel hover:border-forest-500" href="{{ route('public.show',[$section,$record->id]) }}"><h3 class="font-bold">{{ $record->title ?? $record->name }}</h3><p class="mt-3 text-sm leading-6 text-slate-500">{{ \Illuminate\Support\Str::limit($record->excerpt ?? $record->description ?? $record->position,130) }}</p></a>@endforeach</div></section>
@endif
@endforeach
@if($term === '')<p class="panel mt-8 text-slate-500">Gunakan kolom pencarian di header untuk mencari berita, pelayanan, perangkat, lembaga, atau usaha warga.</p>
@elseif(!$hasResults)<div class="panel mt-8"><h2 class="font-bold">Belum ada hasil yang sesuai.</h2><p class="mt-3 text-sm text-slate-500">Coba kata yang lebih singkat, seperti “surat”, “desa”, atau nama layanan.</p></div>@endif
</section>
@endsection

