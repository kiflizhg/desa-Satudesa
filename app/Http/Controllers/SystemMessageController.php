<?php

namespace App\Http\Controllers;

use App\Models\SystemMessage;
use App\Models\User;
use App\Notifications\StatusUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SystemMessageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->canUseSystemMessages(), 403);

        $accessibleThreads = SystemMessage::query()
            ->where('sender_id', $user->id)
            ->orWhere('recipient_id', $user->id)
            ->select('thread_id');
        $latestMessageIds = SystemMessage::query()
            ->selectRaw('MAX(id)')
            ->whereIn('thread_id', $accessibleThreads)
            ->groupBy('thread_id');

        return view('system-messages.index', [
            'threads' => SystemMessage::query()->with('sender', 'recipient')->whereIn('id', $latestMessageIds)->latest('id')->paginate(20),
            'recipients' => User::query()->where('account_status', 'active')
                ->whereHas('roles', fn ($query) => $query->whereIn('roles.slug', User::SYSTEM_COORDINATION_ROLES))
                ->whereDoesntHave('roles', fn ($query) => $query->where('roles.slug', 'warga'))
                ->where('id', '!=', $user->id)->with('roles')->orderBy('name')->get(),
            'unreadCounts' => SystemMessage::query()->where('recipient_id', $user->id)->whereNull('read_at')->selectRaw('thread_id, COUNT(*) as total')->groupBy('thread_id')->pluck('total', 'thread_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUseSystemMessages(), 403);

        $data = $request->validate([
            'recipient_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $recipient = User::query()->findOrFail($data['recipient_id']);
        abort_unless($this->canCoordinate($user, $recipient), 403);

        $message = SystemMessage::query()->create([
            'thread_id' => (string) Str::uuid(),
            'sender_id' => $user->id,
            'recipient_id' => $recipient->id,
            'body' => $data['body'],
        ]);
        $recipient->notify(new StatusUpdated(
            'Pesan koordinasi sistem baru dari '.$user->name.'.',
            route('system-messages.show', $message->thread_id),
        ));

        return redirect()->route('system-messages.show', $message->thread_id)->with('success', 'Pesan sistem berhasil dikirim.');
    }

    public function show(Request $request, string $threadId): View
    {
        $user = $request->user();
        abort_unless($user->canUseSystemMessages(), 403);

        $messages = SystemMessage::query()->with('sender', 'recipient')->where('thread_id', $threadId)->orderBy('id')->get();
        abort_if($messages->isEmpty(), 404);
        $firstMessage = $messages->first();
        abort_unless(in_array($user->id, [$firstMessage->sender_id, $firstMessage->recipient_id], true), 404);

        $peer = User::query()->findOrFail($firstMessage->sender_id === $user->id ? $firstMessage->recipient_id : $firstMessage->sender_id);
        abort_unless($this->canCoordinate($user, $peer), 403);

        SystemMessage::query()->where('thread_id', $threadId)->where('recipient_id', $user->id)->whereNull('read_at')->update(['read_at' => now()]);
        $notificationUrl = route('system-messages.show', $threadId);
        $user->unreadNotifications->each(function ($notification) use ($notificationUrl): void {
            if (($notification->data['url'] ?? null) === $notificationUrl) {
                $notification->markAsRead();
            }
        });

        return view('system-messages.show', ['messages' => $messages, 'peer' => $peer, 'threadId' => $threadId]);
    }

    public function reply(Request $request, string $threadId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUseSystemMessages(), 403);

        $firstMessage = SystemMessage::query()->where('thread_id', $threadId)->orderBy('id')->firstOrFail();
        abort_unless(in_array($user->id, [$firstMessage->sender_id, $firstMessage->recipient_id], true), 404);
        $recipient = User::query()->findOrFail($firstMessage->sender_id === $user->id ? $firstMessage->recipient_id : $firstMessage->sender_id);
        abort_unless($this->canCoordinate($user, $recipient), 403);

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        SystemMessage::query()->create([
            'thread_id' => $threadId,
            'sender_id' => $user->id,
            'recipient_id' => $recipient->id,
            'body' => $data['body'],
        ]);
        $recipient->notify(new StatusUpdated(
            'Balasan koordinasi sistem dari '.$user->name.'.',
            route('system-messages.show', $threadId),
        ));

        return redirect()->route('system-messages.show', $threadId)->with('success', 'Balasan berhasil dikirim.');
    }

    private function canCoordinate(User $sender, User $recipient): bool
    {
        if ($sender->id === $recipient->id) {
            return false;
        }

        $senderCanCoordinate = ! $sender->hasRole('warga')
            && collect(User::SYSTEM_COORDINATION_ROLES)->contains(fn (string $role): bool => $sender->hasRole($role));
        $recipientCanCoordinate = ! $recipient->hasRole('warga')
            && collect(User::SYSTEM_COORDINATION_ROLES)->contains(fn (string $role): bool => $recipient->hasRole($role));

        return $senderCanCoordinate && $recipientCanCoordinate && $sender->isActive() && $recipient->isActive();
    }
}
