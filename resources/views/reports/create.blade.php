@extends('layouts.workspace')
@section('title', $service ? 'Ajukan '.$service->name.' — SatuDesa' : 'Laporan '.$sourceLabel.' — SatuDesa')
@section('heading', $service ? 'Ajukan pelayanan' : 'Laporan '.$sourceLabel)
@section('workspace')
<div class="mx-auto max-w-4xl space-y-6">
    <section class="relative isolate overflow-hidden rounded-3xl bg-forest-900 p-6 text-white shadow-lg sm:p-8">
        <div class="absolute inset-y-0 right-0 -z-10 w-1/2 bg-gradient-to-l from-sun-400/20 to-transparent"></div>
        <span class="grid size-12 place-items-center rounded-2xl bg-white/10 text-sun-400"><x-icon :name="$service ? 'service' : 'message'" class="size-6"/></span>
        <p class="mt-5 text-xs font-extrabold uppercase tracking-[.16em] text-sun-400">{{ $service ? 'Langsung ke bidang pelayanan' : 'Aspirasi dan laporan warga' }}</p>
        <h2 class="mt-2 text-2xl font-extrabold sm:text-3xl">{{ $service ? 'Ajukan '.$service->name : 'Kirim laporan '.$sourceLabel }}</h2>
        <p class="mt-3 max-w-2xl text-sm leading-6 text-white/80">{{ $service ? 'Permohonan Anda dikirim langsung kepada perangkat bidang '.$service->department?->name.'. Petugas akan mengirim hasilnya kepada Sekdes untuk ditinjau.' : 'Aspirasi dan pengaduan masuk ke Sekdes terlebih dahulu. Sekdes memeriksa lalu menugaskannya kepada perangkat bidang yang sesuai.' }}</p>
    </section>

    <form class="panel grid gap-5" method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data">
        @csrf
        <label class="grid gap-1.5 text-sm font-bold text-slate-700">Jenis {{ $service ? 'permohonan' : 'laporan' }}
            <select class="field" id="report-category" name="category_id" required>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" data-slug="{{ $category->slug }}" @selected(old('category_id', $selectedCategory?->id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1.5 text-sm font-bold text-slate-700">Jenis pelayanan <span class="font-normal text-slate-500">Pilih untuk permohonan pelayanan. Untuk aspirasi atau pengaduan, biarkan kosong.</span>
            <select class="field" id="report-service" name="service_id">
                <option value="">Bukan permohonan pelayanan</option>
                @foreach($services as $availableService)
                    <option value="{{ $availableService->id }}" @selected(old('service_id', $service?->id) == $availableService->id)>{{ $availableService->name }} · {{ $availableService->department?->name ?? 'Bidang belum ditetapkan' }}</option>
                @endforeach
            </select>
            @error('service_id')<span class="text-xs font-semibold text-red-700">{{ $message }}</span>@enderror
        </label>
        <label class="grid gap-1.5 text-sm font-bold text-slate-700">Judul
            <input class="field" name="title" maxlength="200" value="{{ old('title', $service ? 'Permohonan layanan: '.$service->name : '') }}" placeholder="Contoh: Permohonan surat keterangan" required>
        </label>
        <label class="grid gap-1.5 text-sm font-bold text-slate-700">Ceritakan kebutuhan Anda
            <textarea class="field min-h-40" name="description" maxlength="10000" placeholder="Jelaskan layanan yang diperlukan, keperluan, dan informasi pendukung." required>{{ old('description') }}</textarea>
            <span class="text-xs font-normal text-slate-500">Jangan tulis kata sandi atau informasi rahasia di sini.</span>
        </label>
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="grid gap-1.5 text-sm font-bold text-slate-700">Seberapa mendesak?
                <select class="field" name="priority"><option value="normal">Biasa</option><option value="low">Tidak mendesak</option><option value="high">Penting</option><option value="urgent">Mendesak</option></select>
            </label>
            <label class="grid gap-1.5 text-sm font-bold text-slate-700">Lampiran (jika ada)
                <input class="field" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp">
                <span class="text-xs font-normal text-slate-500">Pilih PDF atau foto, maksimal 5 MB.</span>
            </label>
        </div>
        <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-5">
            <button class="btn-primary gap-2"><x-icon name="arrow" class="size-4"/>{{ $service ? 'Kirim ke bidang pelayanan' : 'Kirim laporan' }}</button>
            <a class="btn-secondary" href="{{ route('services.index') }}">Kembali ke pelayanan</a>
        </div>
    </form>
</div>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const category = document.getElementById('report-category');
        const service = document.getElementById('report-service');
        const serviceCategory = [...category.options].find((option) => option.dataset.slug === 'pelayanan');
        const syncService = () => {
            const isServiceRequest = category.selectedOptions[0]?.dataset.slug === 'pelayanan';
            service.required = isServiceRequest;
            if (!isServiceRequest) {
                service.value = '';
            }
        };

        service.addEventListener('change', () => {
            if (service.value && serviceCategory) {
                category.value = serviceCategory.value;
            }
            syncService();
        });
        category.addEventListener('change', syncService);
        if (service.value && serviceCategory) {
            category.value = serviceCategory.value;
        }
        syncService();
    });
</script>
@endsection
