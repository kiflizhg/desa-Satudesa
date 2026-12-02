@extends('layouts.workspace')
@section('heading', 'Koordinasi: '.$peer->name)
@section('workspace')
<a class="btn-secondary mb-5 inline-flex" href="{{ route('system-messages.index') }}">← Semua koordinasi</a>
<section class="grid gap-3" aria-label="Riwayat pesan sistem">
@foreach($messages as $message)
<article class="panel {{ $message->sender_id === auth()->id() ? 'sm:ml-12' : 'sm:mr-12' }}"><div class="flex flex-wrap items-center justify-between gap-2"><p class="font-bold text-forest-900">{{ $message->sender->name }}</p><time class="text-xs text-slate-400">{{ $message->created_at->format('d M Y H:i') }}</time></div><p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $message->body }}</p></article>
@endforeach
</section>
<form class="panel mt-5 grid gap-4" method="POST" action="{{ route('system-messages.reply', $threadId) }}">@csrf<label class="grid gap-1 text-sm font-bold text-slate-700">Balasan<textarea name="body" class="field min-h-28" maxlength="5000" required>{{ old('body') }}</textarea></label><button class="btn-primary justify-self-start">Kirim balasan</button></form>
@endsection
