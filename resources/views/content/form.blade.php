@extends('layouts.workspace')
@section('heading', ($record ? 'Edit ' : 'Tambah ').$definition['label'])
@section('workspace')
<form class="panel grid gap-5" enctype="multipart/form-data" method="POST" action="{{ $record ? route('content.update', [$section, $record->id]) : route('content.store', $section) }}">@csrf @if($record) @method('PATCH') @endif
@if(in_array($section, ['berita','pengumuman']))<p class="rounded-xl bg-forest-50 p-4 text-sm">Kosongkan waktu publikasi untuk menyimpan draf. Isi waktu sekarang untuk terbit, atau waktu mendatang untuk menjadwalkan publikasi.</p>@endif
@foreach($definition['fields'] as $name => $label)
@php
$type = \App\ContentCatalog::inputType($name);
if ($section === 'produk' && $name === 'unit') { $type = 'text'; }
$value = $record?->{$name} ?? '';
if (is_array($value)) { $value = implode("\n", $value); }
if ($value instanceof \DateTimeInterface) { $value = $value->format('Y-m-d\TH:i'); }
$options = $name === 'type' ? ['berita'=>'Berita', 'kegiatan'=>'Kegiatan'] : ['rencana'=>'Rencana', 'berjalan'=>'Berjalan', 'selesai'=>'Selesai'];
$options = match($name) { 'umkm_id' => [''=>'Pilih usaha'] + $businesses->pluck('name', 'id')->all(), 'department_id' => [''=>'Pilih perangkat penanggung jawab'] + $departments->pluck('name', 'id')->all(), 'category' => [''=>'Pilih kategori'] + ($section === 'produk' ? \App\Models\Product::CATEGORIES : \App\Models\Institution::CATEGORIES), 'unit' => [''=>'Belum ditetapkan'] + \App\Models\VillageOfficial::UNITS, 'availability' => [''=>'Tidak ditampilkan'] + \App\Models\VillageOfficial::AVAILABILITY, default => $options };
if ($name === 'availability_date' && $record?->availability_date) { $value = $record->availability_date->format('Y-m-d'); }
@endphp
<x-field :name="$name" :label="$label" :type="$name === 'umkm_id' ? 'select' : $type" :value="$value" :options="$options" :required="!in_array($type, ['file','checkbox']) && !in_array($name, ['published_at','ends_at','email','category','unit','duties','availability','availability_date','fee','fee_note','price','history','agriculture','greeting','boundaries','office_hours'])"/>
@if($type === 'file' && $value)<img class="max-h-40 rounded-xl" src="{{ asset('storage/'.$value) }}" alt="{{ $label }}">@endif
@endforeach
<div class="flex gap-3"><button class="btn-primary">Simpan</button><a class="btn-secondary" href="{{ route('content.index', $section) }}">Batal</a></div>
</form>
@endsection
