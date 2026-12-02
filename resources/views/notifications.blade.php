@extends('layouts.workspace')
@section('heading', 'Notifikasi')
@section('workspace')
<div class="grid gap-4">@forelse($notifications as $notification)<div class="panel {{ $notification->read_at ? '' : 'border-l-4 border-l-forest-600' }}"><a class="font-bold" href="{{ $notification->data['url'] }}">{{ $notification->data['message'] }}</a><p class="mt-2 text-xs text-slate-500">{{ $notification->created_at->format('d M Y H:i') }}</p>@if(!$notification->read_at)<form class="mt-4" method="POST" action="{{ route('notifications.read', $notification->id) }}">@csrf @method('PATCH')<button class="text-sm font-bold text-forest-700">Tandai sudah dibaca</button></form>@endif</div>@empty<div class="panel py-12 text-center text-slate-500">Belum ada notifikasi. Pembaruan status akan muncul di sini.</div>@endforelse</div><div class="mt-5">{{ $notifications->links() }}</div>
@endsection

