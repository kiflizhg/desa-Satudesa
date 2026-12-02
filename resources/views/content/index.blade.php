@extends('layouts.workspace')
@section('heading', $definition['label'])
@section('workspace')
@if(!($section === 'lembaga' && auth()->user()->isInstitutionManager()) && !($section === 'profil' && $records->total()))
<a class="btn-primary mb-5 inline-flex" href="{{ route('content.create', $section) }}">+ Tambah {{ $definition['label'] }}</a>
@endif
<div class="panel">@forelse($records as $record)<div class="flex flex-wrap items-center justify-between gap-5 border-b border-slate-100 py-4"><div><p class="font-bold">{{ $record->title ?? $record->name }}</p><p class="mt-1 text-xs text-slate-500">Diperbarui {{ $record->updated_at->format('d M Y H:i') }} @if(in_array($section, ['berita','pengumuman'])) · {{ $record->published_at ? 'Publikasi: '.$record->published_at->format('d M Y H:i') : 'Draf' }} @endif</p></div><div class="flex gap-2"><a class="btn-secondary" href="{{ route('content.edit', [$section, $record->id]) }}">Edit</a>@if(auth()->user()->managesAccounts() && in_array($section, ['berita','pengumuman'], true))<form method="POST" action="{{ route('content.destroy', [$section, $record->id]) }}" data-swal-confirm data-swal-confirm-title="Hapus konten ini?" data-swal-confirm-text="Konten akan dihapus dari situs." data-swal-confirm-button="Ya, hapus">@csrf @method('DELETE')<button class="btn-secondary">Hapus</button></form>@endif</div></div>@empty<p class="py-10 text-center text-slate-500">Belum ada data. Tambahkan informasi pertama.</p>@endforelse</div><div class="mt-5">{{ $records->links() }}</div>
@endsection

