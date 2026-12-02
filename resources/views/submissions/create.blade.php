@extends('layouts.workspace')
@section('heading', 'Buat pengajuan')
@section('workspace')
<section class="relative isolate mb-5 min-h-36 overflow-hidden rounded-3xl bg-forest-900 text-white shadow-lg sm:min-h-44"><img src="{{ asset('image/banner.jpg') }}" alt="Kantor Desa Cipakat" class="absolute inset-0 -z-20 h-full w-full object-cover"><div class="absolute inset-0 -z-10 bg-gradient-to-r from-forest-950/90 via-forest-900/60 to-transparent"></div><div class="flex min-h-36 max-w-lg flex-col justify-end p-5 sm:min-h-44 sm:p-6"><p class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-widest text-sun-400"><x-icon name="file" class="size-4"/>{{ auth()->user()->role === 'warga' ? 'Formulir warga' : ($isAdminReport ? 'Laporan Admin' : ($isUmkmReport ? 'Laporan UMKM' : (auth()->user()->role === 'sekretaris_desa' ? 'Koordinasi Sekretariat' : 'Laporan perangkat'))) }}</p><h2 class="mt-2 text-xl font-extrabold sm:text-2xl">{{ $selectedService ? 'Ajukan permohonan layanan.' : (auth()->user()->role === 'warga' ? 'Ceritakan aspirasi atau pengaduan Anda.' : ($isAdminReport ? 'Kirim laporan kepada Sekretaris Desa.' : (auth()->user()->role === 'sekretaris_desa' ? 'Kirim laporan kepada Admin.' : 'Kirim laporan kepada Sekretaris Desa.'))) }}</h2><p class="mt-1 text-xs text-white/80 sm:text-sm">{{ $selectedService ? 'Permohonan langsung diteruskan kepada perangkat bidang layanan yang bertanggung jawab.' : (auth()->user()->role === 'warga' ? 'Aspirasi diterima Sekretaris Desa. Pengaduan diperiksa Kasi Pelayanan.' : ($isAdminReport ? 'Laporan akan masuk ke antrean Sekretaris Desa.' : (auth()->user()->role === 'sekretaris_desa' ? 'Laporan akan masuk ke antrean Admin.' : 'Laporan ini akan masuk ke daftar laporan Sekretaris Desa.'))) }}</p></div></section>
<form action="{{ route('submissions.store') }}" method="POST" enctype="multipart/form-data" class="panel grid gap-5">@csrf
@if(auth()->user()->role === 'warga')
@if($selectedService)
<input type="hidden" name="type" value="permohonan_layanan"><input type="hidden" name="service_id" value="{{ $selectedService->id }}"><div class="rounded-xl border border-forest-100 bg-forest-50 p-4"><p class="text-xs font-bold uppercase tracking-wide text-forest-700">Layanan yang dipilih</p><p class="mt-1 font-extrabold text-forest-900">{{ $selectedService->name }}</p><p class="mt-1 text-sm text-slate-600">Ditangani oleh {{ $selectedService->department->name }}</p></div>
@else
<x-field name="type" label="Jenis laporan" type="select" :value="request('type', 'pengaduan')" :options="['pengaduan' => 'Pengaduan', 'aspirasi' => 'Aspirasi']"/>
@endif
@elseif($isUmkmReport)
<input type="hidden" name="type" value="laporan_umkm">
@elseif($isAdminReport)
<input type="hidden" name="type" value="laporan_admin">
@elseif(auth()->user()->role === 'sekretaris_desa')
<input type="hidden" name="type" value="laporan_sekdes">
@else
<x-field name="type" label="Jenis laporan perangkat" type="select" :value="request('type', 'laporan_perangkat')" :options="['laporan_perangkat' => 'Laporan perangkat', 'laporan_layanan_perangkat' => 'Laporan perangkat layanan']"/>
<div data-service-fields><x-field name="service_id" label="Jenis pelayanan dan perangkat penanggung jawab" type="select" :value="request('service_id')" :options="['' => 'Pilih pelayanan dan perangkat'] + $services->mapWithKeys(fn ($service) => [$service->id => $service->name.' — '.$service->department->name])->all()"/>@if($services->isEmpty())<p class="mt-2 text-sm text-amber-700">Belum ada jenis layanan aktif yang memiliki perangkat penanggung jawab. Minta admin mengatur perangkat pada data jenis layanan.</p>@endif</div>
@endif
<x-field name="title" label="Judul pengajuan"/>
<x-field name="description" label="Uraian kebutuhan / laporan" type="textarea"/>
<x-field name="attachment" label="Dokumen pendukung (PDF/JPG/PNG, maksimal 5 MB)" type="file" accept=".pdf,.jpg,.jpeg,.png" :required="false"/>
<p class="text-sm text-slate-500">Dokumen hanya dapat diakses oleh Anda dan petugas berwenang. Untuk beberapa dokumen, gabungkan dalam satu PDF.</p>
<div class="flex gap-3"><button class="btn-primary">Kirim pengajuan</button><a class="btn-secondary" href="{{ route('submissions.index') }}">Batal</a></div>
</form>
@endsection
