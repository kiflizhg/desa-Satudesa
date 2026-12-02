@extends('layouts.workspace')
@section('heading', $scope === 'umkm' ? 'Konten etalase UMKM' : 'Konten situs')
@section('workspace')
<p class="mb-6 max-w-3xl text-sm leading-6 text-slate-600">{{ $scope === 'umkm' ? 'Atur tulisan, gambar banner, dan fitur yang tampil pada etalase UMKM. Data usaha dan pesanan tersedia pada menu pengelolaan UMKM.' : 'Atur identitas, navigasi, tulisan, banner halaman, footer, dan fitur beranda. Foto maksimal 4 MB; jika tidak memilih foto baru, gambar saat ini tetap digunakan.' }}</p>
<form class="grid gap-5" enctype="multipart/form-data" method="POST" action="{{ $scope === 'umkm' ? route('umkm-admin.settings.update') : route('site-settings.update') }}">
    @csrf
    @method('PATCH')
    @foreach(collect($fields)->groupBy('group') as $group => $groupFields)
    <section class="panel grid gap-5"><div><h2 class="text-base font-extrabold text-forest-900">{{ $group }}</h2><p class="mt-1 text-xs text-slate-500">Perubahan akan tampil pada situs publik setelah disimpan.</p></div>
    @foreach($groupFields as $name => $field)
        @php($value = $settings[$name] ?? $field['default'])
        @if($field['type'] === 'image')
            <div>
                <x-field :name="$name" :label="$field['label']" type="file" :required="false" />
                @if($value)
                    <img class="mt-3 h-32 w-auto max-w-full rounded-xl border border-slate-200 object-cover" src="{{ str_starts_with($value, 'image/') ? asset($value) : asset('storage/'.$value) }}" alt="Pratinjau {{ $field['label'] }}">
                @endif
            </div>
        @elseif($field['type'] === 'checkbox')
            <x-field :name="$name" :label="$field['label']" type="checkbox" :value="$value" :required="false" />
        @else
            <x-field :name="$name" :label="$field['label']" :type="$field['type']" :value="$value" :required="true" />
        @endif
    @endforeach
    </section>
    @endforeach
    <div class="flex flex-wrap gap-3"><button class="btn-primary">Simpan perubahan</button><a class="btn-secondary" href="{{ route('home') }}">Lihat situs publik</a></div>
</form>
@endsection
