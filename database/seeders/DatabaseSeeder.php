<?php

namespace Database\Seeders;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\Role;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Support\LeaveBalance;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Location;
use App\Models\Payslip;
use App\Models\Shift;
use App\Models\User;
use App\Support\SimplePdf;
use App\Support\Week;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * DEMO-DATA — alleen voor lokaal testen, nooit in productie draaien.
 *
 * Testaccounts (wachtwoord voor alle drie: Demo-Wachtwoord-2026!):
 *   Admin (IT):     admin@secuzorg.test
 *   Leidinggevende: leidinggevende@secuzorg.test
 *   Medewerker:     medewerker@secuzorg.test
 */
class DatabaseSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'Demo-Wachtwoord-2026!';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('De demo-seeder draait niet in productie.');

            return;
        }

        mt_srand(2026);

        $this->user('Sven Koster', 'admin@secuzorg.test', 'SZ-0002', 'IT-support', 24, Role::Admin);
        $manager = $this->user('Rachid Bakker', 'leidinggevende@secuzorg.test', 'SZ-0001', 'Leidinggevende planning', 40, Role::Manager);

        $employees = collect([
            ['Sanne de Vries', 'medewerker@secuzorg.test', 'Zorgbeveiliger', 32],
            ['Mohamed el Amrani', 'mohamed.elamrani@secuzorg.test', 'Senior zorgbeveiliger', 36],
            ['Lisa Jansen', 'lisa.jansen@secuzorg.test', 'Zorgbeveiliger', 24],
            ['Kevin Pinas', 'kevin.pinas@secuzorg.test', 'Teamleider beveiliging', 38],
            ['Fatma Yilmaz', 'fatma.yilmaz@secuzorg.test', 'Zorgbeveiliger', 32],
            ['Daan Verhoeven', 'daan.verhoeven@secuzorg.test', 'Receptiebeveiliger', 28],
            ['Priya Ramdin', 'priya.ramdin@secuzorg.test', 'Zorgbeveiliger', 32],
            ['Jeroen van Dijk', 'jeroen.vandijk@secuzorg.test', 'Mobiele surveillant', 36],
            ['Noura Haddou', 'noura.haddou@secuzorg.test', 'Zorgbeveiliger', 20],
            ['Tim de Groot', 'tim.degroot@secuzorg.test', 'Zorgbeveiliger', 32],
            ['Ayoub Benali', 'ayoub.benali@secuzorg.test', 'Senior zorgbeveiliger', 36],
            ['Emma Smit', 'emma.smit@secuzorg.test', 'Receptiebeveiliger', 16],
        ])->map(fn ($e, $i) => $this->user($e[0], $e[1], 'SZ-'.(1001 + $i), $e[2], $e[3], Role::Employee));

        // Eén inactieve oud-medewerker om de filter te laten zien.
        $this->user('Bas Mulder', 'bas.mulder@secuzorg.test', 'SZ-0999', 'Zorgbeveiliger', 32, Role::Employee)
            ->forceFill(['active' => false])->save();

        $locations = collect([
            ['Spoedeisende Hulp', 'Ziekenhuis Rijnoever (demo)', 'Ziekenhuislaan 1', 'Rotterdam', 'blue'],
            ['GGZ Kliniek De Linde', 'Stichting De Linde (demo)', 'Lindelaan 12', 'Rotterdam', 'green'],
            ['Verpleeghuis Het Anker', 'Zorggroep Haven (demo)', 'Ankerplein 4', 'Schiedam', 'amber'],
            ['Hoofdingang & receptie', 'Ziekenhuis Rijnoever (demo)', 'Ziekenhuislaan 1', 'Rotterdam', 'violet'],
            ['Woonzorgcentrum De Hoven', 'Zorggroep Haven (demo)', 'Hovenstraat 30', 'Vlaardingen', 'rose'],
        ])->map(fn ($l) => Location::create(['name' => $l[0], 'client' => $l[1], 'address' => $l[2], 'city' => $l[3], 'color' => $l[4], 'active' => true]));

        $this->seedShifts($employees, $locations, $manager);
        $this->seedPayslips($employees, $manager);
        $this->seedMessages();
        $this->seedLeave($employees, $manager);
        $this->seedPortalMessages($employees, $manager);

        AuditLog::create(['user_id' => $manager->id, 'action' => 'employees_imported', 'description' => 'Import: 12 nieuw, 0 bijgewerkt, 0 overgeslagen', 'ip_address' => '127.0.0.1', 'created_at' => now()->subDays(20)]);

        $this->command?->info('Demo-data aangemaakt. Testaccounts staan bovenin database/seeders/DatabaseSeeder.php.');
    }

    private function user(string $name, string $email, string $number, string $title, int $hours, Role $role): User
    {
        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => self::DEMO_PASSWORD,
            'employee_number' => $number,
            'job_title' => $title,
            'phone' => '06'.mt_rand(10000000, 99999999),
            'contract_hours' => $hours,
        ]);
        $user->forceFill(['role' => $role, 'active' => true, 'email_verified_at' => now(), 'created_at' => now()->subMonths(mt_rand(2, 30))])->save();

        return $user;
    }

    private function seedShifts($employees, $locations, User $manager): void
    {
        $patterns = [
            'vroeg' => [7, 0, 8 * 60, 30],
            'dag' => [9, 0, 8 * 60, 30],
            'laat' => [15, 0, 8 * 60, 30],
            'nacht' => [23, 0, 8 * 60, 45],
        ];
        $posts = ['Receptie', 'Surveillance', 'Toegangscontrole', 'Afdeling GGZ', 'Spoedeisende hulp', 'Nachtronde'];

        $thisWeek = Week::current();
        $from = $thisWeek->previous()->start;
        $to = $thisWeek->next()->end();

        for ($day = CarbonImmutable::instance($from); $day < $to; $day = $day->addDay()) {
            $isNextWeek = $day >= $thisWeek->next()->start;

            // Rotatie zodat elke dag andere mensen werken; elke medewerker max. één dienst per dag.
            $offset = (int) $day->dayOfYear;
            $working = $employees->values()->filter(fn ($e, $i) => ($i + $offset) % 3 !== 0)->values();

            foreach ($working as $i => $employee) {
                $patternKey = array_keys($patterns)[($i + $offset) % 4];
                [$h, $m, $minutes, $break] = $patterns[$patternKey];

                // Geen nachtdienst vlak voor een vroege dienst van dezelfde persoon (rust).
                $start = $day->setTime($h, $m);
                $end = $start->addMinutes($minutes);

                if (Shift::where('user_id', $employee->id)->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists()) {
                    continue;
                }

                $shift = new Shift([
                    'user_id' => $employee->id,
                    'location_id' => $locations[($i + $offset) % $locations->count()]->id,
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'break_minutes' => $break,
                    'post' => $posts[($i + $offset) % count($posts)],
                    'notes' => $i % 7 === 0 ? 'Melden bij de teamleider van de afdeling bij aanvang.' : null,
                ]);
                $shift->created_by = $manager->id;
                // Volgende week grotendeels nog concept, zodat "Publiceer week" te testen is.
                $shift->published_at = $isNextWeek && $i % 2 === 0 ? null : now()->subDays(3);
                $shift->save();
            }

            // Elke dag één open dienst in deze en volgende week.
            if ($day >= $thisWeek->start) {
                $open = new Shift([
                    'user_id' => null,
                    'location_id' => $locations[$offset % $locations->count()]->id,
                    'starts_at' => $day->setTime(19, 0),
                    'ends_at' => $day->setTime(23, 30),
                    'break_minutes' => 0,
                    'post' => 'Extra ondersteuning avond',
                ]);
                $open->created_by = $manager->id;
                $open->published_at = $isNextWeek ? null : now()->subDays(3);
                $open->save();
            }
        }
    }

    private function seedPayslips($employees, User $manager): void
    {
        Storage::disk('local')->deleteDirectory('payslips');

        foreach ($employees as $index => $employee) {
            // De laatste medewerker heeft nog geen strook voor vorige maand (toont "Ontbreekt").
            $months = $index === $employees->count() - 1 ? [2, 3] : [1, 2, 3];

            foreach ($months as $back) {
                $period = now()->startOfMonth()->subMonths($back);
                $hours = round($employee->contract_hours * 4.33 + mt_rand(-6, 6), 2);
                $gross = round($hours * (17.85 + ($employee->contract_hours > 34 ? 2.5 : 0)), 2);
                $net = round($gross * 0.78, 2);

                $pdf = SimplePdf::make([
                    [50, 770, 18, 'SecuZorg Group B.V.', true],
                    [50, 750, 10, 'Loonstrook (DEMO) - niet geldig als officieel document'],
                    [50, 710, 12, 'Medewerker: '.$employee->name, true],
                    [50, 692, 11, 'Personeelsnummer: '.$employee->employee_number],
                    [50, 674, 11, 'Periode: '.ucfirst($period->translatedFormat('F Y'))],
                    [50, 640, 11, 'Gewerkte uren'], [400, 640, 11, number_format($hours, 2, ',', '.')],
                    [50, 622, 11, 'Bruto loon'], [400, 622, 11, 'EUR '.number_format($gross, 2, ',', '.')],
                    [50, 604, 11, 'Loonheffing en premies'], [400, 604, 11, '- EUR '.number_format($gross - $net, 2, ',', '.')],
                    [50, 576, 12, 'Netto uitbetaald', true], [400, 576, 12, 'EUR '.number_format($net, 2, ',', '.'), true],
                ]);

                $path = 'payslips/'.$employee->id.'/'.Str::uuid().'.pdf.enc';
                Storage::disk('local')->put($path, Crypt::encryptString($pdf));

                $payslip = Payslip::create([
                    'user_id' => $employee->id,
                    'year' => $period->year,
                    'month' => $period->month,
                    'gross_amount' => (string) $gross,
                    'net_amount' => (string) $net,
                    'hours' => $hours,
                    'file_path' => $path,
                    'file_hash' => hash('sha256', $pdf),
                    'uploaded_by' => $manager->id,
                ]);
                if ($back > 1) {
                    $payslip->forceFill(['viewed_at' => $period->addMonth()->addDays(3)])->save();
                }
            }
        }
    }

    private function seedLeave($employees, User $manager): void
    {
        $today = CarbonImmutable::today();
        $nextWeek = Week::current()->next()->start;

        $make = function (User $user, LeaveType $type, CarbonImmutable $start, CarbonImmutable $end, bool $allDay, LeaveStatus $status, ?string $reason = null, ?string $note = null, int $createdDaysAgo = 3) use ($manager) {
            $leave = new LeaveRequest(['type' => $type, 'starts_at' => $start, 'ends_at' => $end, 'all_day' => $allDay, 'reason' => $reason]);
            $leave->user()->associate($user);
            $leave->hours = LeaveBalance::calculateHours($user, $start, $end, $allDay);
            $leave->status = $status;
            if (in_array($status, [LeaveStatus::Approved, LeaveStatus::Rejected], true)) {
                $leave->reviewed_by = $manager->id;
                $leave->reviewed_at = now()->subDays(max(0, $createdDaysAgo - 1));
                $leave->review_note = $note;
            }
            $leave->created_at = now()->subDays($createdDaysAgo);
            $leave->save();

            // Goedgekeurd verlof: diensten in die periode zijn open diensten (zoals bij goedkeuren in de app).
            if ($status === LeaveStatus::Approved) {
                Shift::where('user_id', $user->id)->overlapping($start, $end)->update(['user_id' => null]);
            }

            return $leave;
        };

        [$sanne, $mohamed, $lisa, $kevin, $fatma] = $employees->take(5)->all();

        $make($sanne, LeaveType::Vacation, CarbonImmutable::create($today->year, 7, 13), CarbonImmutable::create($today->year, 7, 25), true, LeaveStatus::Approved, 'Zomervakantie', 'Fijne vakantie!', 160);
        $make($sanne, LeaveType::Vacation, $nextWeek->addWeeks(2), $nextWeek->addWeeks(2)->addDays(5), true, LeaveStatus::Pending, 'Weekje weg met de kinderen', null, 1);
        $make($sanne, LeaveType::Medical, $today->subDays(20)->setTime(9, 0), $today->subDays(20)->setTime(11, 0), false, LeaveStatus::Cancelled, 'Tandarts', null, 25);

        $make($mohamed, LeaveType::Special, $today, $today->addDays(3), true, LeaveStatus::Approved, 'Huwelijk van mijn broer', 'Gefeliciteerd namens het team!', 10);
        $make($lisa, LeaveType::Medical, $nextWeek->addDay()->setTime(9, 0), $nextWeek->addDay()->setTime(11, 30), false, LeaveStatus::Pending, 'Controle bij het ziekenhuis', null, 2);
        $make($kevin, LeaveType::Vacation, $today->addDays(4), $today->addDays(7), true, LeaveStatus::Rejected, 'Lang weekend weg', 'Te weinig bezetting door de feestdagen. Kun je een week later?', 6);
        $make($fatma, LeaveType::Vacation, $nextWeek->addDays(2), $nextWeek->addDays(5), true, LeaveStatus::Pending, 'Familiebezoek', null, 1);
    }

    private function seedPortalMessages($employees, User $manager): void
    {
        $send = function (User $from, $to, string $subject, string $body, bool $important, int $daysAgo, ?Message $parent = null, bool $read = false) {
            $message = new Message(['subject' => $subject, 'body' => $body, 'important' => $important, 'parent_id' => $parent?->id]);
            $message->sender()->associate($from);
            $message->created_at = now()->subDays($daysAgo)->setTime(9, 15);
            $message->save();
            $message->recipients()->attach(collect($to)->pluck('id')->mapWithKeys(fn ($id) => [$id => ['read_at' => $read ? now()->subDays(max(0, $daysAgo - 1)) : null]])->all());

            return $message;
        };

        $all = $employees->values();
        $send($manager, $all, 'Nieuwe huisregels Spoedeisende Hulp', "Beste collega's,\n\nVanaf maandag geldt op de SEH een nieuwe procedure voor bezoekers na 22:00 uur. Bezoekers melden zich altijd eerst bij de receptie; jij begeleidt ze naar de afdeling.\n\nVragen? Stuur me gerust een bericht.\n\nGroet,\nRachid", true, 2);
        $training = $send($manager, $all->take(6), 'Training de-escalatie 9 januari', "Hoi,\n\nOp 9 januari is er een opfristraining de-escalatie van 13:00 tot 17:00 uur. De uren worden ingeroosterd. Laat even weten als je niet kunt.", false, 5, null, true);
        $question = $send($all[2], [$manager], 'Re: Training de-escalatie 9 januari', "Ik kan helaas niet op 9 januari, dan heb ik een tandartsafspraak. Is er een andere datum?", false, 4, $training);
        $send($manager, [$all[2]], 'Re: Training de-escalatie 9 januari', "Geen probleem Lisa, je kunt aansluiten bij de groep van 16 januari. Ik zet je erbij.", false, 3, $question);
    }

    private function seedMessages(): void
    {
        $messages = [
            ['Ingrid Hoekstra', 'Zorggroep Haven (demo)', 'ingrid.hoekstra@voorbeeld.nl', 'advies', 'Wij merken op onze psychogeriatrische afdeling meer onrust in de avonduren. Graag plannen we een adviesgesprek over beveiliging tussen 18:00 en 23:00.', 1],
            ['Martijn Bos', 'Ziekenhuis Rijnoever (demo)', 'm.bos@voorbeeld.nl', 'offerte', 'Kunt u een offerte maken voor extra beveiliging op de spoedeisende hulp tijdens de feestdagen?', 3],
            ['Yasmina Ouali', null, 'yasmina.ouali@voorbeeld.nl', 'werken', 'Ik heb mijn diploma beveiliger en werk graag in de zorg. Zijn er vacatures in de regio Rotterdam?', 6],
        ];

        foreach ($messages as [$name, $org, $email, $subject, $body, $daysAgo]) {
            $message = ContactMessage::create(['name' => $name, 'organisation' => $org, 'email' => $email, 'subject' => $subject, 'message' => $body, 'ip_address' => '127.0.0.1']);
            $message->forceFill(['created_at' => now()->subDays($daysAgo), 'read_at' => $daysAgo > 4 ? now()->subDays(2) : null])->save();
        }
    }
}
