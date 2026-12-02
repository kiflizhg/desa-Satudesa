<?php

namespace App\Http\Controllers;

use App\Models\UmkmBusiness;
use App\Models\UmkmMessage;
use App\Models\User;
use App\Notifications\PortalNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UmkmCommunicationController extends Controller
{
    public function inbox(Request $request): View
    {
        $admin = $request->user();
        abort_unless($admin->hasRole('admin_umkm') && $admin->hasPermission('umkm.manage'), 403);

        $businesses = UmkmBusiness::query()
            ->whereHas('messages')
            ->with(['owner', 'category', 'registration', 'latestMessage.sender'])
            ->withCount(['messages as unread_messages_count' => fn ($query) => $query
                ->whereNull('read_at')
                ->whereHas('sender.roles', fn ($roles) => $roles->where('roles.slug', 'warga'))])
            ->orderByDesc(UmkmMessage::query()
                ->select('created_at')
                ->whereColumn('business_id', 'umkm_businesses.id')
                ->latest('id')
                ->limit(1))
            ->paginate(15);

        return view('umkm-messages.inbox', ['businesses' => $businesses]);
    }

    public function show(Request $request, UmkmBusiness $business): View
    {
        $this->authorizeConversation($request->user(), $business);
        $user = $request->user();

        $business->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('umkm-messages.show', [
            'business' => $business->load(['owner', 'category', 'registration']),
            'messages' => $business->messages()->with('sender')->orderBy('id')->paginate(40),
            'isAdmin' => $user->hasRole('admin_umkm'),
        ]);
    }

    public function store(Request $request, UmkmBusiness $business): RedirectResponse
    {
        $this->authorizeConversation($request->user(), $business);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $user = $request->user();
        $message = $business->messages()->create([
            'sender_id' => $user->id,
            'message' => trim($data['message']),
        ]);

        if ($business->owner_id === $user->id) {
            User::query()->whereHas('roles', fn ($query) => $query->where('roles.slug', 'admin_umkm'))
                ->get()
                ->each(fn (User $admin): mixed => $admin->notify(new PortalNotice(
                    'Pesan baru dari '.$user->name.' untuk usaha '.$business->name.'.',
                    route('umkm.messages.show', $business),
                )));
        } else {
            $business->owner?->notify(new PortalNotice(
                'Admin UMKM membalas pesan tentang usaha '.$business->name.'.',
                route('umkm.messages.show', $business),
            ));
        }

        return redirect()->route('umkm.messages.show', $business)
            ->with('success', 'Pesan terkirim. Admin UMKM dan pemilik usaha dapat melihatnya di percakapan ini.');
    }

    private function authorizeConversation(User $user, UmkmBusiness $business): void
    {
        $isUmkmAdmin = $user->hasRole('admin_umkm') && $user->hasPermission('umkm.manage');
        $isBusinessOwner = $user->hasRole('warga') && $business->owner_id === $user->id;

        abort_unless($isUmkmAdmin || $isBusinessOwner, 403);
    }
}
