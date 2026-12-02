@extends('layouts.workspace')
@section('heading', 'Kategori laporan')
@section('workspace')
<p class="mb-5 text-slate-600">Sekdes mengatur bidang bawaan untuk membantu klasifikasi. Setiap disposisi tetap harus ditinjau dan dikirim manual kepada perangkat yang dipilih.</p>
<div class="grid gap-4">
    @foreach($categories as $category)
        <form method="POST" action="{{ route('report-categories.update', $category) }}" class="panel grid gap-4">
            @csrf @method('PATCH')
            <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="font-bold">{{ $category->name }}</h2><span class="badge">{{ $category->slug }}</span></div>
            <x-field name="name" label="Nama kategori" :value="$category->name"/>
            <label class="grid gap-1 text-sm font-semibold">Bidang bawaan
                <select class="field" name="default_department_slug">
                    <option value="">Belum ditentukan</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->slug }}" @selected($category->default_department_slug === $department->slug)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Kategori aktif untuk laporan baru</label>
            <button class="btn-secondary justify-self-start">Simpan kategori</button>
        </form>
    @endforeach
</div>
@endsection
