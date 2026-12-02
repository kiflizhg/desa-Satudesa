@extends('layouts.workspace')
@section('heading', 'Koordinasi sistem')
@section('workspace')
<p class="mb-5 text-sm leading-6 text-slate-600">Ruang koordinasi Admin Utama, Admin UMKM, Sekdes, dan perangkat desa. Pilih petugas sebagai penerima, sampaikan konteks dengan jelas, lalu balas pesan pada percakapan yang sama. Warga tidak memakai kanal ini; informasi untuk warga dikirim melalui berita dan pengumuman publik.</p>
@if($recipients->isNotEmpty())
<details class="panel mb-6" @if($errors->any()) open @endif><summary class="min-h-11 cursor-pointer content-center font-bold">+ Buat pesan koordinasi</summary><form class="mt-4 grid gap-4" method="POST" action="{{ route('system-messages.store') }}">@csrf
<label class="grid gap-1 text-sm font-bold text-slate-700">Tujuan<select name="recipient_id" class="field" required><option value="">Pilih penerima</option>@foreach($recipients as $recipient)<option value="{{ $recipient->id }}" @selected(old('recipient_id') == $recipient->id)>{{ $recipient->name }} · {{ \App\Models\User::ROLES[$recipient->role] ?? $recipient->role }}</option>@endforeach</select></label>
<label class="grid gap-1 text-sm font-bold text-slate-700">Pesan<textarea name="body" class="field min-h-28" maxlength="5000" required>{{ old('body') }}</textarea></label><button class="btn-primary justify-self-start">Kirim pesan</button></form></details>
@endif
@if($recipients->isEmpty())<p class="panel mb-5 text-sm text-slate-600">Belum ada petugas aktif lain yang dapat menerima pesan koordinasi.</p>@endif
<section class="grid gap-3" aria-label="Percakapan koordinasi">
@forelse($threads as $message)
@php($peer = $message->sender_id === auth()->id() ? $message->recipient : $message->sender)
<a class="panel block transition hover:border-forest-400 {{ ($unreadCounts[$message->thread_id] ?? 0) > 0 ? 'border-l-4 border-l-forest-600' : '' }}" href="{{ route('system-messages.show', $message->thread_id) }}"><div class="flex flex-wrap items-center justify-between gap-3"><span class="font-bold text-forest-900">{{ $peer?->name ?? 'Akun tidak tersedia' }}</span>@if(($unreadCounts[$message->thread_id] ?? 0) > 0)<span class="badge">{{ $unreadCounts[$message->thread_id] }} belum dibaca</span>@endif</div><p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ $message->body }}</p><p class="mt-2 text-xs text-slate-400">{{ $message->created_at->format('d M Y H:i') }}</p></a>
@empty<div class="panel py-10 text-center text-sm text-slate-500">Belum ada pesan koordinasi sistem.</div>@endforelse
</section><div class="mt-5">{{ $threads->links() }}</div>
@endsection
