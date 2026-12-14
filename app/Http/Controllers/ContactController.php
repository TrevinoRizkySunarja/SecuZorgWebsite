<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(Request $request): View
    {
        // Tijdstempel in de sessie: formulieren die binnen 3 seconden verstuurd worden zijn vrijwel altijd bots.
        $request->session()->put('contact_form_started', now()->getTimestamp());

        return view('public.contact', [
            'subjects' => ContactMessage::SUBJECTS,
            'preset' => array_key_exists((string) $request->query('onderwerp'), ContactMessage::SUBJECTS)
                ? $request->query('onderwerp')
                : 'advies',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'organisation' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{6,40}$/'],
            'subject' => ['required', Rule::in(array_keys(ContactMessage::SUBJECTS))],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'privacy' => ['accepted'],
        ], [
            'privacy.accepted' => 'Geef toestemming om je gegevens te gebruiken voor het beantwoorden van je vraag.',
            'phone.regex' => 'Vul een geldig telefoonnummer in.',
        ]);

        // Honeypot + minimale invultijd (OWASP A04: anti-spam zonder tracking-captcha).
        $startedAt = (int) $request->session()->pull('contact_form_started', 0);
        $isBot = filled($request->input('website')) || $startedAt === 0 || now()->getTimestamp() - $startedAt < 3;

        if ($isBot) {
            Log::notice('Contactformulier als spam geweigerd', ['ip' => $request->ip()]);

            // Doe alsof het gelukt is, zodat bots niets leren.
            return redirect()->route('contact')->with('status', 'contact-sent');
        }

        unset($data['privacy']);
        ContactMessage::create($data + ['ip_address' => $request->ip()]);

        return redirect()->route('contact')->with('status', 'contact-sent');
    }
}
