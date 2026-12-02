@extends('layouts.workspace')
@section('heading', $submission->reference_number)
@section('workspace')
@if(auth()->user()->role === 'warga')
<section class="relative isolate mb-5 min-h-32 overflow-hidden rounded-3xl bg-violet-900 text-white shadow-lg"><img src="{{ asset('image/gedung.jpg') }}" alt="Warga di balai desa" class="absolute inset-0 -z-20 h-full w-full object-cover"><div class="absolute inset-0 -z-10 bg-gradient-to-r from-violet-950/90 via-violet-900/65 to-transparent"></div><div class="flex min-h-32 max-w-lg flex-col justify-end p-5"><p class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-widest text-violet-100"><x-icon name="message" class="size-4"/>Pantau laporan</p><h2 class="mt-2 text-xl font-extrabold">Perkembangan laporan Anda</h2></div></section>
@endif
<div class="panel"><span class="badge">{{ \App\Models\Submission::STATUSES[$submission->status] ?? $submission->status }}</span><h2 class="mt-4 text-2xl font-bold">{{ $submission->title }}</h2><p class="mt-3 whitespace-pre-line leading-7 text-slate-600">{{ $submission->description }}</p>
<dl class="mt-5 grid gap-4 border-t border-slate-100 pt-5 text-sm sm:grid-cols-2"><div><dt class="text-slate-500">Diajukan oleh</dt><dd class="font-bold">{{ $submission->user->name }}</dd></div><div><dt class="text-slate-500">Bidang penanganan</dt><dd class="font-bold">{{ $submission->department?->name ?? (\App\Models\User::ROLES[$submission->assigned_role] ?? $submission->assigned_role) }}</dd></div><div><dt class="text-slate-500">Layanan / kategori</dt><dd>{{ $submission->service?->name ?? ucfirst($submission->category) }}</dd></div></dl>
@if($submission->attachment_path)<a class="btn-secondary mt-5 inline-flex" href="{{ route('submissions.attachment', $submission) }}">Unduh dokumen pendukung</a>@endif</div>
<section class="panel mt-6"><h2 class="text-lg font-bold">Pesan dan koordinasi laporan</h2><p class="mt-1 text-sm text-slate-500">Pesan hanya dapat dilihat pengirim dan petugas yang sedang menangani laporan ini. Catatan internal tidak ditampilkan kepada warga.</p><div class="mt-5 grid gap-3">@forelse($messages as $message)<article class="rounded-xl border border-slate-100 p-4"><div class="flex flex-wrap items-center justify-between gap-2"><p class="font-bold text-forest-900">{{ $message->sender->name }} @if($message->visibility === 'internal')<span class="badge">Catatan internal</span>@endif</p><time class="text-xs text-slate-400">{{ $message->created_at->format('d M Y H:i') }}</time></div><p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $message->body }}</p></article>@empty<p class="text-sm text-slate-500">Belum ada pesan pada laporan ini.</p>@endforelse</div>
<form action="{{ route('submissions.messages.store', $submission) }}" method="POST" class="mt-5 grid gap-4 border-t border-slate-100 pt-5">@csrf
<label class="grid gap-1 text-sm font-bold text-slate-700">{{ auth()->user()->role === 'warga' ? 'Pesan untuk petugas' : 'Pesan atau klarifikasi' }}<textarea name="body" class="field min-h-24" maxlength="5000" required>{{ old('body') }}</textarea></label>
@if(auth()->user()->role !== 'warga')<label class="grid max-w-sm gap-1 text-sm font-bold text-slate-700">Visibilitas<select name="visibility" class="field"><option value="public">Dapat dilihat warga</option><option value="internal">Internal petugas</option></select></label>@endif
<button class="btn-primary justify-self-start">Kirim pesan</button></form></section>
<div class="panel mt-6"><h2 class="mb-5 text-lg font-bold">Riwayat penanganan</h2>@forelse($submission->history ?? [] as $event)<div class="border-l-2 border-forest-100 pb-6 pl-5"><p class="font-bold">{{ \App\Models\Submission::STATUSES[$event['status']] ?? $event['status'] }}</p><p class="mt-1 text-sm text-slate-600">{{ $event['note'] }}</p><p class="mt-2 text-xs text-slate-400">{{ $event['by'] }} · {{ \Illuminate\Support\Carbon::parse($event['at'])->format('d M Y H:i') }}</p></div>@empty<p class="text-sm text-slate-500">Riwayat lama belum tersedia.</p>@endforelse</div>
@if($submission->processableBy(auth()->user()) && $submission->status !== 'completed')
<form action="{{ route('submissions.update', $submission) }}" method="POST" class="panel mt-6 grid gap-5">@csrf @method('PATCH')
<h2 class="text-lg font-bold">Tindak lanjut pengajuan</h2>
<x-field name="status" label="Tahap berikutnya" type="select" :options="$nextStatuses"/>
@if($canRouteToDepartment)<x-field name="department_id" label="Perangkat / bidang tujuan (pilih saat diteruskan)" type="select" :value="$submission->department_id" :options="['' => 'Pilih perangkat tujuan'] + $departments->all()"/>@else<input type="hidden" name="department_id" value="{{ $submission->department_id }}">@endif
<x-field name="staff_note" label="Catatan untuk warga" type="textarea"/>
<button class="btn-primary justify-self-start">Simpan tindak lanjut</button></form>
@endif
@endsection

