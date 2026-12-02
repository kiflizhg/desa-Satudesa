@extends('layouts.workspace')
@section('heading', 'Konten & tampilan')
@section('workspace')
<p class="mb-5 text-slate-600">Pilih berita atau pengumuman yang ingin diterbitkan dan diperbarui.</p>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">@foreach($modules as $key => $module)<a class="panel transition hover:border-forest-500" href="{{ route('content.index', $key) }}"><span class="text-sm font-bold uppercase tracking-wide text-forest-700">{{ $module['label'] }}</span><p class="mt-2 text-sm text-slate-500">Kelola teks, gambar, dan data {{ strtolower($module['label']) }}.</p><span class="mt-4 inline-block text-sm font-bold">Kelola →</span></a>@endforeach</div>
@endsection
