@extends(auth()->check() ? 'layouts.workspace' : 'layouts.app')

@section('title', $title.' — SatuDesa Cipakat')
@if(auth()->check())
    @section('heading', $title)
@endif

@section(auth()->check() ? 'workspace' : 'content')
@if(! $record && in_array($section, ['umkm', 'produk'], true))
    @include('public.umkm-catalog')
@else
<section class="border-b border-forest-100 bg-forest-50 py-12 sm:py-16">
    <div class="container-site">
        <p class="section-kicker">{{ $profile?->name ?? 'Desa Cipakat' }}</p>
        <h1 class="section-title mt-3">{{ $title }}</h1>
        @if($profile?->tagline)<p class="mt-4 max-w-2xl leading-7 text-slate-600">{{ $profile->tagline }}</p>@endif
    </div>
</section>

<div class="mx-auto w-full max-w-7xl space-y-8 py-3">
    @if($section === 'pelayanan' && ! $record)
        <section class="mx-auto flex max-w-5xl flex-col gap-5 rounded-3xl border border-forest-100 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div class="flex items-start gap-4">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-forest-50 text-forest-700"><x-icon name="service" class="size-6"/></span>
                <div><h2 class="text-lg font-extrabold text-forest-900">Pilih layanan yang Anda perlukan</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Baca persyaratan pada layanan, lalu ajukan melalui akun warga. Permohonan dikirim langsung kepada petugas bidang; setelah ditangani, hasilnya dikirim kepada Sekdes untuk ditinjau.</p></div>
            </div>
            @if(auth()->check() && auth()->user()->hasRole('warga') && ! auth()->user()->isVerifiedResident())
                <a class="btn-secondary shrink-0 gap-2" href="{{ route('accounts.status') }}"><x-icon name="users" class="size-4"/>Cek verifikasi akun</a>
            @elseif(! auth()->check() || auth()->user()->hasRole('warga'))
                <a class="btn-primary shrink-0 gap-2" href="{{ route('reports.create', ['category' => 'pelayanan']) }}"><x-icon name="file" class="size-4"/>Ajukan layanan</a>
            @else
                <p class="rounded-xl bg-slate-50 px-4 py-3 text-center text-xs text-slate-500">Pengajuan layanan menggunakan akun warga.</p>
            @endif
        </section>
    @endif
    @if($section === 'aspirasi')
        <section class="panel mx-auto flex max-w-4xl flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"><div><h2 class="text-lg font-bold text-forest-900">Sampaikan aspirasi kepada Sekdes</h2><p class="mt-1 text-sm text-slate-600">Masuk ke akun warga untuk mengirim aspirasi dan memantau tindak lanjutnya.</p></div><a class="btn-primary shrink-0" href="{{ auth()->check() ? route('reports.create') : route('login') }}">{{ auth()->check() ? 'Buat laporan' : 'Masuk untuk melanjutkan' }}</a></section>
    @endif
    @if($record)
        <article class="panel mx-auto max-w-4xl">
            @php($recordImage = $record->media ?? $record->cover ?? null)
            @if($recordImage?->path)<img class="mb-6 max-h-[28rem] w-full rounded-xl object-cover" src="{{ asset('storage/'.$recordImage->path) }}" alt="{{ $recordImage->alt_text ?? $record->title ?? $record->name }}">@endif
            <p class="section-kicker">{{ \Illuminate\Support\Str::headline($section) }}</p>
            <h2 class="mt-3 text-2xl font-extrabold text-forest-900 sm:text-3xl">{{ $record->title ?? $record->name }}</h2>
            @if($record->published_at ?? false)<time class="mt-3 block text-sm text-slate-500">{{ $record->published_at->translatedFormat('d F Y') }}</time>@endif
            <div class="mt-6 whitespace-pre-line leading-8 text-slate-700">{{ $record->body ?? $record->description ?? '' }}</div>
            @if($section === 'umkm')
                <div class="mt-6 grid gap-3 rounded-2xl bg-forest-50 p-5 text-sm text-slate-700 sm:grid-cols-2">
                    <p><span class="font-bold text-forest-900">Jenis usaha:</span> {{ $record->category?->name ?? 'Belum dicatat' }}</p>
                    <p><span class="font-bold text-forest-900">Persetujuan:</span> Disetujui Admin UMKM</p>
                    @if($record->address)<p><span class="font-bold text-forest-900">Alamat:</span> {{ $record->address }}</p>@endif
                    @if($record->phone)<p><span class="font-bold text-forest-900">Telepon:</span> {{ $record->phone }}</p>@endif
                    <p><span class="font-bold text-forest-900">Sertifikasi:</span> Belum tercatat dalam data usaha.</p>
                </div>
                @if($record->social_links)<div class="mt-4 flex flex-wrap gap-3 text-sm">@foreach(['Instagram' => 'instagram', 'Facebook' => 'facebook', 'TikTok' => 'tiktok', 'Situs usaha' => 'website'] as $label => $key)@if(filled($record->social_links[$key] ?? null))<a class="font-bold text-forest-700 underline" href="{{ $record->social_links[$key] }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>@endif @endforeach</div>@endif
                <section class="mt-8 border-t border-slate-100 pt-6"><h3 class="text-lg font-extrabold text-forest-900">Produk dan jasa</h3>
                    @if($record->products->isNotEmpty())<div class="mt-4 grid gap-3 sm:grid-cols-2">@foreach($record->products as $product)<a class="group rounded-xl border border-slate-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-forest-200 hover:shadow-md" href="{{ route('public.show', ['produk', $product->id]) }}"><p class="text-xs font-bold text-forest-700">{{ $product->category?->name ?? 'Produk/jasa' }}</p><p class="mt-1 font-extrabold text-forest-900">{{ $product->title }}</p><p class="mt-2 text-sm font-bold text-forest-800">Rp {{ number_format($product->price, 0, ',', '.') }} / {{ $product->unit }}</p></a>@endforeach</div>@else<p class="mt-3 text-sm text-slate-600">Belum ada produk atau jasa yang diterbitkan untuk usaha ini.</p>@endif
                </section>
            @endif
            @if($section === 'pelayanan')
                <div class="mt-6 grid gap-3 rounded-2xl bg-forest-50 p-5 text-sm text-slate-700 sm:grid-cols-2">
                    @if($record->department)<p><span class="font-bold text-forest-900">Petugas:</span> {{ $record->department->name }}</p>@endif
                    @if($record->processing_time)<p><span class="font-bold text-forest-900">Lama proses:</span> {{ $record->processing_time }}</p>@endif
                    <p><span class="font-bold text-forest-900">Biaya:</span> {{ $record->fee === null ? ($record->fee_note ?: 'Hubungi kantor desa untuk informasi biaya') : ($record->fee === 0 ? 'Gratis' : 'Rp '.number_format($record->fee, 0, ',', '.')) }}</p>
                    @if($record->requirements)<div><p class="font-bold text-forest-900">Berkas yang perlu disiapkan:</p><ul class="mt-1 list-inside list-disc">@foreach($record->requirements as $requirement)<li>{{ $requirement }}</li>@endforeach</ul></div>@endif
                </div>
                @if(auth()->check() && auth()->user()->hasRole('warga') && ! auth()->user()->isVerifiedResident())
                    <a class="btn-secondary mt-5 inline-flex gap-2" href="{{ route('accounts.status') }}"><x-icon name="users" class="size-4"/>Periksa status akun</a>
                @elseif(! auth()->check() || auth()->user()->hasRole('warga'))
                    <a class="btn-primary mt-5 inline-flex gap-2" href="{{ route('reports.create', ['category' => 'pelayanan', 'service' => $record->id]) }}"><x-icon name="file" class="size-4"/>Ajukan layanan ini</a>
                @endif
            @endif
            @if($section === 'profil' && $profile)
                @if($profile->vision)<h3 class="mt-8 text-xl font-bold text-forest-900">Visi Desa</h3><p class="mt-3 whitespace-pre-line leading-7 text-slate-700">{{ $profile->vision }}</p>@endif
                @if($profile->missions)<h3 class="mt-8 text-xl font-bold text-forest-900">Misi Desa</h3><ul class="mt-3 list-inside list-disc space-y-2 text-slate-700">@foreach($profile->missions as $mission)<li>{{ $mission }}</li>@endforeach</ul>@endif
                @if($profile->address)<p class="mt-8 text-sm text-slate-600">{{ $profile->address }}</p>@endif
            @endif
        </article>
        @if($section === 'produk' && $record->business?->status === 'approved')
            <section class="panel mx-auto max-w-4xl" aria-labelledby="pesan-produk-title"><div class="flex flex-wrap items-start justify-between gap-4"><div><p class="section-kicker">Produk usaha warga</p><h2 class="mt-2 text-xl font-extrabold text-forest-900">{{ $record->business->name }}</h2><p class="mt-2 text-sm text-slate-600">{{ $record->business->address }} · Telepon usaha {{ $record->business->phone }}</p></div><span class="badge">{{ $record->stock > 0 ? 'Stok tersedia' : 'Stok habis' }}</span></div><p class="mt-4 text-2xl font-extrabold text-forest-800">Rp {{ number_format($record->price, 0, ',', '.') }} <span class="text-sm font-medium text-slate-500">/ {{ $record->unit }}</span></p><p class="mt-1 text-sm text-slate-600">Sisa stok: {{ $record->stock }} {{ $record->unit }}</p>
                @if($record->business->social_links)<div class="mt-3 flex flex-wrap gap-3 text-sm">@foreach(['Instagram' => 'instagram', 'Facebook' => 'facebook', 'TikTok' => 'tiktok', 'Situs usaha' => 'website'] as $label => $key)@if(filled($record->business->social_links[$key] ?? null))<a class="font-bold text-forest-700 underline" href="{{ $record->business->social_links[$key] }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>@endif @endforeach</div>@endif
                @if($record->stock < 1)
                    <p class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Stok produk sedang habis. Silakan cek kembali nanti atau hubungi pemilik usaha.</p>
                @elseif(! auth()->check())
                    <a class="btn-primary mt-5 inline-flex" href="{{ route('login') }}">Masuk untuk membeli</a>
                @elseif(auth()->user()->hasRole('warga') && ! auth()->user()->isVerifiedResident())
                    <a class="btn-secondary mt-5 inline-flex" href="{{ route('accounts.status') }}">Verifikasi akun untuk membeli</a>
                @elseif(auth()->user()->hasRole('warga') && auth()->id() === $record->business->owner_id)
                    <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Ini produk usaha Anda sendiri. Akun pemilik tidak dapat membeli produknya sendiri.</p>
                @elseif(auth()->user()->isVerifiedResident())
                    @php($residentProfile = auth()->user()->residentProfile)
                    <form class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2" method="POST" action="{{ route('umkm-orders.store', $record) }}">@csrf<h3 id="pesan-produk-title" class="font-bold text-forest-900 sm:col-span-2">Beli produk ini</h3><label class="grid gap-1 text-sm font-semibold">Jumlah<input class="field" type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="100" required></label><label class="grid gap-1 text-sm font-semibold">Nama pemesan<input class="field" name="customer_name" value="{{ old('customer_name', auth()->user()->name) }}" required></label><label class="grid gap-1 text-sm font-semibold">Nomor telepon<input class="field" name="customer_phone" value="{{ old('customer_phone', $residentProfile?->phone) }}" required></label><label class="grid gap-1 text-sm font-semibold">Alamat pengantaran / pengambilan<input class="field" name="delivery_address" value="{{ old('delivery_address', $residentProfile?->address) }}" required></label><label class="grid gap-1 text-sm font-semibold sm:col-span-2">Catatan untuk penjual<textarea class="field" name="customer_note" rows="2">{{ old('customer_note') }}</textarea></label><p class="text-xs leading-5 text-slate-500 sm:col-span-2">Pesanan dikirim ke Admin UMKM untuk diteruskan kepada pemilik usaha. Pastikan jumlah dan alamat sudah benar.</p><button class="btn-primary justify-self-start sm:col-span-2">Buat pesanan</button></form>
                @else
                    <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Pemesanan hanya tersedia untuk warga yang sudah masuk dan terverifikasi.</p>
                @endif
            </section>
        @endif
    @endif

    @if($section === 'profil' && $profile && ! $record)
        <article class="panel mx-auto max-w-4xl">
            <p class="section-kicker">Identitas desa</p>
            <h2 class="mt-3 text-2xl font-extrabold text-forest-900">{{ $profile->name ?? 'Desa Cipakat' }}</h2>
            @if($profile->tagline)<p class="mt-2 font-semibold text-forest-700">{{ $profile->tagline }}</p>@endif
            @if($profile->description)<p class="mt-5 whitespace-pre-line leading-8 text-slate-700">{{ $profile->description }}</p>@endif
            @if($profile->vision)<h3 class="mt-8 text-xl font-bold text-forest-900">Visi Desa</h3><p class="mt-3 whitespace-pre-line leading-7 text-slate-700">{{ $profile->vision }}</p>@endif
            @if($profile->missions)<h3 class="mt-8 text-xl font-bold text-forest-900">Misi Desa</h3><ul class="mt-3 list-inside list-disc space-y-2 text-slate-700">@foreach($profile->missions as $mission)<li>{{ $mission }}</li>@endforeach</ul>@endif
            @if($profile->address)<p class="mt-8 text-sm text-slate-600">{{ $profile->address }}</p>@endif
        </article>
    @endif

    @foreach($sections as $contentSection)
        <article class="panel mx-auto max-w-4xl">
            @if($contentSection->media)<img class="mb-5 max-h-80 w-full rounded-xl object-cover" src="{{ asset('storage/'.$contentSection->media->path) }}" alt="{{ $contentSection->media->alt_text ?? $contentSection->title }}">@endif
            @if($contentSection->title)<h2 class="text-xl font-bold text-forest-900">{{ $contentSection->title }}</h2>@endif
            @if($contentSection->body)<p class="mt-4 whitespace-pre-line leading-7 text-slate-700">{{ $contentSection->body }}</p>@endif
        </article>
    @endforeach

    @if($records->count())
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($records as $item)
                <article class="panel">
                    @if($item->media?->path ?? false)<img class="mb-4 aspect-video w-full rounded-xl object-cover" src="{{ asset('storage/'.$item->media->path) }}" alt="{{ $item->media->alt_text ?? $item->title }}">@endif
                    <p class="section-kicker">{{ \Illuminate\Support\Str::headline($section) }}</p>
                    <h2 class="mt-2 text-lg font-bold text-forest-900"><a href="{{ route('public.show', [$section, $item->id]) }}">{{ $item->title ?? $item->name }}</a></h2>
                    <p class="mt-3 line-clamp-4 text-sm leading-6 text-slate-600">{{ $item->excerpt ?? $item->description ?? $item->body ?? '' }}</p>
                    @if($section === 'pelayanan')
                        <div class="mt-4 grid gap-2 rounded-xl bg-forest-50 p-4 text-xs text-slate-600">
                            @if($item->department)<p><span class="font-bold text-forest-900">Petugas:</span> {{ $item->department->name }}</p>@endif
                            @if($item->processing_time)<p><span class="font-bold text-forest-900">Lama proses:</span> {{ $item->processing_time }}</p>@endif
                            <p><span class="font-bold text-forest-900">Biaya:</span> {{ $item->fee === null ? ($item->fee_note ?: 'Hubungi kantor desa untuk informasi biaya') : ($item->fee === 0 ? 'Gratis' : 'Rp '.number_format($item->fee, 0, ',', '.')) }}</p>
                            @if($item->requirements)<div><p class="font-bold text-forest-900">Siapkan berkas:</p><ul class="mt-1 list-inside list-disc">@foreach($item->requirements as $requirement)<li>{{ $requirement }}</li>@endforeach</ul></div>@endif
                        </div>
                        @if(auth()->check() && auth()->user()->hasRole('warga') && ! auth()->user()->isVerifiedResident())
                            <a class="btn-secondary mt-4 w-full justify-center gap-2" href="{{ route('accounts.status') }}"><x-icon name="users" class="size-4"/>Akun perlu diverifikasi</a>
                        @elseif(! auth()->check() || auth()->user()->hasRole('warga'))
                            <a class="btn-primary mt-4 w-full justify-center gap-2" href="{{ route('reports.create', ['category' => 'pelayanan', 'service' => $item->id]) }}"><x-icon name="file" class="size-4"/>Ajukan layanan ini</a>
                        @else
                            <p class="mt-4 rounded-xl bg-slate-50 p-3 text-center text-xs text-slate-500">Pengajuan layanan tersedia untuk akun warga.</p>
                        @endif
                    @else
                        <a class="mt-4 inline-flex text-sm font-bold text-forest-700" href="{{ route('public.show', [$section, $item->id]) }}">Baca selengkapnya →</a>
                    @endif
                </article>
            @endforeach
        </div>
        @if(method_exists($records, 'links'))<div>{{ $records->links() }}</div>@endif
    @elseif(! $record && $sections->isEmpty())
        <div class="panel mx-auto max-w-4xl py-10 text-center">
            <h2 class="font-bold text-forest-900">Informasi sedang disiapkan</h2>
            <p class="mt-2 text-sm text-slate-600">Konten akan ditampilkan setelah diterbitkan oleh pemerintah desa.</p>
        </div>
    @endif
</div>
@endif
@endsection
