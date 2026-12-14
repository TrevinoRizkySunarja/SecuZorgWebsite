<?php

namespace App\Imports;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Leest een CSV (export uit Excel, Nmbrs, AFAS, ...) en maakt/werkt medewerkers bij.
 * Elke rij wordt apart gevalideerd; foute rijen worden overgeslagen en gerapporteerd.
 */
final class EmployeeCsvImporter
{
    public const MAX_ROWS = 500;

    /** Toegestane kolomnamen (kleine letters, zonder spaties) → veld. */
    private const HEADER_MAP = [
        'naam' => 'name', 'name' => 'name', 'volledigenaam' => 'name',
        'email' => 'email', 'e-mail' => 'email', 'emailadres' => 'email', 'e-mailadres' => 'email',
        'personeelsnummer' => 'employee_number', 'personeelsnr' => 'employee_number', 'nummer' => 'employee_number', 'employeenumber' => 'employee_number',
        'functie' => 'job_title', 'jobtitle' => 'job_title', 'rol' => 'job_title',
        'telefoon' => 'phone', 'telefoonnummer' => 'phone', 'mobiel' => 'phone', 'phone' => 'phone',
        'contracturen' => 'contract_hours', 'uren' => 'contract_hours', 'urenperweek' => 'contract_hours',
    ];

    /** @var list<array{line:int, name:string, errors:list<string>}> */
    public array $failures = [];

    /** @var list<int> */
    public array $createdIds = [];

    /** @var list<int> */
    public array $updatedIds = [];

    public function __construct(
        private readonly bool $updateExisting = false,
        private readonly bool $sendInvites = false,
    ) {}

    public function import(UploadedFile $file): void
    {
        $rows = $this->parse($file);

        $seenEmails = [];

        DB::transaction(function () use ($rows, &$seenEmails) {
            foreach ($rows as $line => $row) {
                $email = Str::lower((string) ($row['email'] ?? ''));

                if ($email !== '' && isset($seenEmails[$email])) {
                    $this->fail($line, $row, ['E-mailadres komt dubbel voor in het bestand (ook op regel '.$seenEmails[$email].').']);

                    continue;
                }
                $seenEmails[$email] = $line;

                $this->importRow($line, $row);
            }
        });

        if ($this->sendInvites) {
            User::whereIn('id', $this->createdIds)->each(
                fn (User $user) => Password::sendResetLink(['email' => $user->email])
            );
        }
    }

    /** @param array<string, string|null> $row */
    private function importRow(int $line, array $row): void
    {
        $existing = isset($row['email']) ? User::where('email', Str::lower($row['email']))->first() : null;

        if ($existing && ! $this->updateExisting) {
            $this->fail($line, $row, ['Bestaat al (vink "bestaande medewerkers bijwerken" aan om te overschrijven).']);

            return;
        }

        if ($existing && ! $existing->isEmployee()) {
            $this->fail($line, $row, ['Dit e-mailadres hoort bij een leidinggevende en wordt niet gewijzigd.']);

            return;
        }

        $validator = Validator::make($row, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'employee_number' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_.]+$/', Rule::unique('users', 'employee_number')->ignore($existing?->id)],
            'job_title' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{6,40}$/'],
            'contract_hours' => ['nullable', 'integer', 'min:0', 'max:60'],
        ], [
            'employee_number.regex' => 'Personeelsnummer bevat ongeldige tekens.',
            'phone.regex' => 'Telefoonnummer is ongeldig.',
        ], [
            'name' => 'naam', 'email' => 'e-mail', 'employee_number' => 'personeelsnummer',
            'job_title' => 'functie', 'phone' => 'telefoon', 'contract_hours' => 'contracturen',
        ]);

        if ($validator->fails()) {
            $this->fail($line, $row, $validator->errors()->all());

            return;
        }

        $data = $validator->validated();
        $data['email'] = Str::lower($data['email']);

        if ($existing) {
            $existing->update(array_filter($data, fn ($v) => $v !== null && $v !== ''));
            $this->updatedIds[] = $existing->id;

            return;
        }

        $user = new User($data);
        $user->password = Str::password(40);
        $user->forceFill(['role' => Role::Employee, 'active' => true, 'email_verified_at' => now()])->save();
        $this->createdIds[] = $user->id;
    }

    /**
     * @return array<int, array<string, string|null>> regelnummer => rij
     */
    private function parse(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            throw new RuntimeException('Bestand kan niet gelezen worden.');
        }

        try {
            $firstLine = (string) fgets($handle);
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? $firstLine; // UTF-8 BOM van Excel
            // Nederlandse Excel exporteert met ';', internationaal met ','.
            $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

            $headers = array_map(
                fn ($h) => self::HEADER_MAP[Str::of($h)->lower()->replace([' ', '_'], '')->trim()->toString()] ?? null,
                str_getcsv(trim($firstLine), $delimiter, '"', '')
            );

            if (! in_array('name', $headers, true) || ! in_array('email', $headers, true)) {
                throw new RuntimeException('De eerste regel moet minimaal de kolommen "naam" en "email" bevatten.');
            }

            $rows = [];
            $line = 1;
            while (($cells = fgetcsv($handle, 4096, $delimiter, '"', '')) !== false) {
                $line++;

                if ($cells === [null] || implode('', $cells) === '') {
                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    throw new RuntimeException('Maximaal '.self::MAX_ROWS.' medewerkers per import.');
                }

                $row = [];
                foreach ($headers as $i => $field) {
                    if ($field !== null) {
                        $row[$field] = $this->clean($cells[$i] ?? null);
                    }
                }
                $rows[$line] = $row;
            }

            if ($rows === []) {
                throw new RuntimeException('Het bestand bevat geen medewerkers.');
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /** Normaliseert tekst en haalt spreadsheet-formules weg (CSV/formula injection). */
    private function clean(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = mb_convert_encoding($value, 'UTF-8', mb_detect_encoding($value, ['UTF-8', 'Windows-1252', 'ISO-8859-1'], true) ?: 'UTF-8');
        $value = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '');
        $value = ltrim($value, "=+@\t\r");

        return $value === '' ? null : $value;
    }

    /** @param array<string, string|null> $row */
    private function fail(int $line, array $row, array $errors): void
    {
        $this->failures[] = [
            'line' => $line,
            'name' => (string) ($row['name'] ?? $row['email'] ?? 'onbekend'),
            'errors' => array_values($errors),
        ];
    }
}
