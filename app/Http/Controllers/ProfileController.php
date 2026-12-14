<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Persoonsgegevens worden beheerd door de leidinggevende (één bron van waarheid voor HR).
 * Medewerkers zien hun gegevens hier en kunnen hun wachtwoord wijzigen.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }
}
