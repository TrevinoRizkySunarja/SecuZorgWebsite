<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Notifications\NewPortalMessage;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Inbox voor iedereen: ontvangen berichten lezen en beantwoorden. */
class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter') === 'ongelezen' ? 'ongelezen' : 'alle';

        $messages = $request->user()
            ->receivedMessages()
            ->with('sender')
            ->when($filter === 'ongelezen', fn ($q) => $q->wherePivotNull('read_at'))
            ->orderByDesc('messages.created_at')
            ->paginate(20)
            ->withQueryString();

        return view('inbox.index', [
            'messages' => $messages,
            'filter' => $filter,
            'unread' => $request->user()->unreadMessageCount(),
        ]);
    }

    public function show(Request $request, Message $message): View
    {
        // 404 i.p.v. 403: verraad niet dat een bericht met dit ID bestaat.
        abort_unless(Gate::allows('view', $message), 404);

        $user = $request->user();
        $user->receivedMessages()->wherePivotNull('read_at')->updateExistingPivot($message->id, ['read_at' => now()]);

        $message->load(['sender', 'parent.sender']);

        return view('inbox.show', [
            'message' => $message,
            'isSender' => $message->sender_id === $user->id,
            'canReply' => Gate::allows('reply', $message),
            'replies' => $message->replies()->with('sender')
                ->where(fn ($q) => $q->where('sender_id', $user->id)->orWhereHas('recipients', fn ($r) => $r->whereKey($user->id)))
                ->oldest()->get(),
        ]);
    }

    public function reply(Request $request, Message $message): RedirectResponse
    {
        abort_unless(Gate::allows('view', $message), 404);
        abort_unless(Gate::allows('reply', $message), 403);

        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']], [], ['body' => 'bericht']);

        $reply = new Message([
            'subject' => str_starts_with($message->subject, 'Re: ') ? $message->subject : 'Re: '.mb_substr($message->subject, 0, 140),
            'body' => $data['body'],
            'important' => false,
            'parent_id' => $message->id,
        ]);
        $reply->sender()->associate($request->user());
        $reply->save();
        $reply->recipients()->attach($message->sender_id);

        $message->sender->notify(new NewPortalMessage($reply));
        Audit::log('message_sent', 'Antwoord gestuurd aan '.$message->sender->name.': '.$reply->subject, $reply);

        return redirect()->route('inbox.show', $message)->with('success', 'Je antwoord is verstuurd naar '.$message->sender->name.'.');
    }
}
