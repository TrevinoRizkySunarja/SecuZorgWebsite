# SecuZorg Group – website + medewerkersportaal

Laravel 13 + Breeze (Blade) + Tailwind. Publieke website voor SecuZorg Group en een beveiligd portaal met drie rollen:

| Rol | Kan |
|---|---|
| **Admin** (IT-support of leidinggevende met adminrechten) | Alles van een leidinggevende, plus **accounts en rollen beheren** (aanmaken, rol wijzigen, (de)activeren, definitief verwijderen met wachtwoordbevestiging) en **locaties verwijderen**. Je kunt je eigen rol niet wijzigen en er blijft altijd minimaal één actieve admin. |
| **Leidinggevende** | Rooster maken (weekraster, nachtdiensten, open diensten, kopiëren, publiceren), medewerkers beheren en **importeren via CSV** (daarna gesorteerd op het actuele rooster), **verlof beoordelen**, loonstroken uploaden, locaties beheren, **berichten sturen naar de inbox van medewerkers**, website-aanvragen lezen, logboek inzien |
| **Medewerker** | Eigen rooster (alleen gepubliceerd), **verlof aanvragen**, eigen loonstroken bekijken/downloaden, **inbox** (berichten lezen en beantwoorden), profiel + wachtwoord wijzigen |

### Rooster: drag & drop per halfuur

- **Dag-tijdlijn** (Rooster → "Dag · per halfuur", of klik op een datum): 00:00 tot 08:00 de volgende ochtend (nachtdiensten volledig zichtbaar).
  - Balk **naar links/rechts slepen** = halfuur eerder/later. **Linker- of rechterrand slepen** = halfuur langer of korter.
  - **Naar een andere rij slepen** = andere medewerker; naar "Open diensten" = niemand ingeroosterd.
  - **Drop zones**: vorige/volgende dag en vorige/volgende week (tijd blijft gelijk).
  - **Toetsenbord**: ← → halfuur verschuiven, Shift + ← → korter/langer, ↑ ↓ andere medewerker, Enter = openen.
- **Weekraster**: dienst naar een andere dag of medewerker slepen, of naar vorige/volgende week. Uren per medewerker worden direct bijgewerkt.
- Elke wijziging wordt **direct opgeslagen** met een melding en **"Ongedaan maken"**. De server controleert alles opnieuw: halfuur-raster, dubbele boekingen, goedgekeurd verlof, max. 16 uur, actieve medewerker. Wordt een dienst korter dan de pauze, dan wordt de pauze automatisch verkleind.
- **Gelijktijdig plannen**: heeft een collega de dienst intussen gewijzigd, dan wordt je wijziging geweigerd (409) in plaats van zijn werk te overschrijven.
- Tijden in het dienstformulier gaan ook per halfuur.

### Inbox

- Leidinggevenden en admins sturen berichten aan **alle medewerkers**, **iedereen die deze/volgende week op een locatie is ingeroosterd**, of **specifieke personen**. Optioneel "belangrijk" en een e-mailmelding (zonder inhoud).
- Medewerkers lezen en **beantwoorden** berichten; de afzender ziet per bericht **wie het gelezen heeft** en de antwoorden.
- Inhoud wordt versleuteld opgeslagen; alleen afzender en ontvangers kunnen een bericht openen.

### Verlof

- **Aanvragen**: soort (vakantie, bijzonder, arts/tandarts, tijd-voor-tijd, ouderschaps-, onbetaald verlof), hele dag(en) of van-tot tijden, reden (versleuteld opgeslagen, verplicht bij bijzonder/onbetaald). Controle op overlap met eigen aanvragen, max. 90 dagen, max. 30 dagen terug.
- **Uren**: zijn er al diensten in die periode, dan tellen die uren; anders contracturen ÷ 5 per werkdag; deel van een dag = werkelijke uren. Leidinggevende kan het aantal aanpassen bij goedkeuren.
- **Saldo**: per kalenderjaar; standaard het wettelijk minimum (4 × contracturen per week), per medewerker aan te passen. Alleen vakantieverlof gaat van het saldo af.
- **Beoordelen**: leidinggevende ziet saldo vóór/na, ingeroosterde diensten in die periode en welke collega's ook weg zijn. Goedkeuren kan de diensten direct op "open" zetten; afwijzen vereist een toelichting. Beide kanten krijgen een e-mail.
- **Rooster**: goedgekeurd verlof blokkeert inroosteren en wordt overgeslagen bij "kopieer vorige week"; verlof (en aangevraagd verlof) is zichtbaar in beide roosters en in de medewerkerslijst.
- Medewerker kan een aanvraag intrekken zolang die in behandeling is.

Er is **geen openbare registratie**: de leidinggevende maakt accounts aan; de medewerker stelt zelf een wachtwoord in via een e-maillink.

## Lokaal draaien

```powershell
composer install
npm install
copy .env.example .env   # alleen eerste keer
php artisan key:generate # alleen eerste keer
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Open http://localhost:8000. Of via Herd: map `Prive` parken en `http://prive.test` openen.

### Demo-accounts (alleen lokaal, via de seeder)

| Rol | E-mail | Wachtwoord |
|---|---|---|
| Admin (IT) | admin@secuzorg.test | Demo-Wachtwoord-2026! |
| Leidinggevende | leidinggevende@secuzorg.test | Demo-Wachtwoord-2026! |
| Medewerker | medewerker@secuzorg.test | Demo-Wachtwoord-2026! |

De seeder weigert te draaien als `APP_ENV=production`.

### Tests

```powershell
php artisan test
```

83 tests: admin-rechten en accountbeheer, inbox (rechten, antwoorden, XSS), drag & drop (halfuur, verlengen, andere medewerker/dag, overlap, verlof, conflict, undo), inloggen/brute force, rolrechten, IDOR op loonstroken, import (incl. formule-injectie), dubbele boekingen, nachtdiensten, publiceren, verlof (aanvragen, rechten, saldo, goedkeuren, koppeling met rooster), beveiligingsheaders, contactformulier (XSS, honeypot, rate limit) en een rooktest die elke pagina met demo-data rendert.

## OWASP Top 10 – wat er is gedaan

| Risico | Maatregel |
|---|---|
| **A01 Broken Access Control** | `role:`-middleware op alle beheerroutes (standaard 403), `PayslipPolicy` (eigen strook of leidinggevende, anders 404), geen registratie, `role`/`active` niet mass-assignable, leidinggevenden niet bewerkbaar via medewerkerschermen, geweigerde toegang wordt gelogd |
| **A02 Cryptografie / misconfiguratie** | Loonstrook-PDF's **versleuteld** op de privé-disk (`storage/app/private`), bedragen en telefoonnummers versleuteld in de database, sessies versleuteld, HTTPS + HSTS in productie, SHA-256-hash controle bij openen |
| **A03 Injectie / XSS** | Alleen Eloquent/parameter binding, LIKE-wildcards ge-escaped, Blade escapet alle output, strikte **Content-Security-Policy met nonce** (geen inline scripts, geen `eval`; daarom geen Alpine.js), CSV-formules (`=`, `+`, `@`) worden verwijderd |
| **A04 Insecure Design** | Rate limits op login, wachtwoord-reset, contactformulier, uploads en downloads; honeypot + minimale invultijd; deactiveren i.p.v. verwijderen (historie blijft) |
| **A05 Security Misconfiguration** | Headers: CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, COOP/CORP; `X-Powered-By` weg; portaalpagina's `no-store`; eigen foutpagina's zonder technische details |
| **A06 Kwetsbare componenten** | `composer audit` en `npm audit`: 0 kwetsbaarheden (14-12-2026). Geen externe scripts of Google Fonts (lettertypen zelf gehost, ook AVG) |
| **A07 Authenticatie** | Wachtwoord min. 12 tekens + hoofd/kleine letter, cijfer, leesteken; in productie check op gelekte wachtwoorden (HIBP); 5 pogingen → 15 min blokkade per account+IP, 25 per IP; geen user enumeration bij "wachtwoord vergeten"; inactieve accounts worden direct uitgelogd; sessie 60 min |
| **A08 Integriteit** | CSRF op alle formulieren, uploads gecontroleerd op extensie, MIME-type én magic bytes (`%PDF-`), willekeurige bestandsnamen |
| **A09 Logging** | Logboek (alleen-toevoegen) voor inloggen, mislukte pogingen, blokkades, roosterwijzigingen, imports, loonstrook-uploads en -downloads; geen wachtwoorden in logs |
| **A10 Fouten / SSRF** | Geen uitgaande requests op basis van gebruikersinvoer; nette foutpagina's (403/404/419/429/500); logging faalt nooit hard |

## Checklist vóór livegang

- [ ] `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, nieuwe `APP_KEY`
- [ ] Echte database (MySQL/PostgreSQL) en mailserver (`MAIL_*`) instellen, anders komen uitnodigingen niet aan
- [ ] **Niet** `--seed` draaien in productie; eerste leidinggevende aanmaken met `php artisan tinker`
- [ ] HTTPS-certificaat
- [ ] Back-ups van database **en** `storage/app/private` (zonder `APP_KEY` zijn de loonstroken niet te ontsleutelen: bewaar die sleutel veilig)
- [ ] Privacyverklaring laten controleren en aanvullen (KvK, adres, contactpersoon)
- [ ] Eigen foto's in `public/images/hero.jpg` (wordt automatisch gebruikt op de homepage)
- [ ] Aanbevolen vervolgstap: tweestapsverificatie (2FA) voor leidinggevenden

## Design

Design system: [design-system/secuzorg/MASTER.md](design-system/secuzorg/MASTER.md). Merkblauw #1D5EAB behouden, Lexend + Source Sans 3, rustig en toegankelijk (contrast ≥ 4.5:1).
