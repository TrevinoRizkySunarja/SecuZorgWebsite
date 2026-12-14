<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Message;
use App\Models\Shift;
use App\Models\User;
use App\Notifications\NewPortalMessage;
use App\Support\Audit;
use App\Support\Week;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Berichten versturen naar de inbox van medewerkers (leidinggevenden en admins). */
class OutboxController extends Controller
{
    public function index(Request $request): View
    {
        return view('manager.outbox.index', [
            'messages' => Message::query()
                ->where('sender_id', $request->user()->id)
                ->withCount(['recipients', 'recipients as read_count' => fn ($q) => $q->whereNotNull('message_recipients.read_at')])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return view('manager.outbox.create', [
            'users' => User::query()->active()->whereKeyNot($request->user()->id)->orderByRaw("case role when 'employee' then 0 else 1 end")->orderBy('name')->get(['id', 'name', 'role', 'job_title']),
            'locations' => Location::active()->orderBy('name')->get(['id', 'name']),
            'preselected' => collect((array) $request->query('aan'))->map(fn ($id) => (int) $id)->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'audience' => ['required', Rule::in(['all', 'location', 'selected'])],
            'location_id' => ['exclude_unless:audience,location', 'required', 'integer', Rule::exists('locations', 'id')],
            'recipients' => ['exclude_unless:audience,selected', 'required', 'array', 'min:1', 'max:500'],
            'recipients.*' => ['integer', Rule::exists('users', 'id')->where('active', true)],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'important' => ['boolean'],
            'notify' => ['boolean'],
        ], [
            'recipients.required' => 'Kies minimaal één ontvanger.',
            'location_id.required' => 'Kies een locatie.',
        ], ['subject' => 'onderwerp', 'body' => 'bericht']);

        $sender = $request->user();

        $recipientIds = match ($data['audience']) {
            'all' => User::employees()->active()->pluck('id'),
            // Iedereen die deze of volgende week op die locatie is ingeroosterd.
            'location' => Shift::query()
                ->where('location_id', $data['location_id'])
                ->whereNotNull('user_id')
                ->between(Week::current()->start, Week::current()->next()->end())
                ->distinct()
                ->pluck('user_id'),
            default => collect($data['recipients']),
        };
        $recipientIds = $recipientIds->map(fn ($id) => (int) $id)->reject(fn ($id) => $id === $sender->id)->unique()->values();

        if ($recipientIds->isEmpty()) {
            return back()->withInput()->withErrors(['audience' => 'Er zijn geen ontvangers voor deze keuze (bijv. niemand ingeroosterd op die locatie).']);
        }

        $message = new Message([
            'subject' => $data['subject'],
            'body' => $data['body'],
            'important' => $request->boolean('important'),
        ]);
        $message->sender()->associate($sender);

        DB::transaction(function () use ($message, $recipientIds) {
            $message->save();
            $message->recipients()->attach($recipientIds->all());
        });

        if ($request->boolean('notify')) {
            Notification::send(User::whereIn('id', $recipientIds)->get(), new NewPortalMessage($message));
        }

        Audit::log('message_sent', 'Bericht "'.$message->subject.'" verstuurd aan '.$recipientIds->count().' ontvanger(s)', $message);

        return redirect()->route('manager.outbox.show', $message)->with('success', 'Bericht verstuurd naar '.$recipientIds->count().' '.($recipientIds->count() === 1 ? 'persoon' : 'personen').'.');
    }

    public function show(Request $request, Message $message): View
    {
        abort_unless($message->sender_id === $request->user()->id, 404);

        return view('manager.outbox.show', [
            'message' => $message,
            'recipients' => $message->recipients()->orderBy('name')->get(),
            'replies' => $message->replies()->with('sender')->oldest()->get(),
        ]);
    }
}
