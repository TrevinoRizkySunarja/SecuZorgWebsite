<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Imports\EmployeeCsvImporter;
use App\Support\Audit;
use App\Support\RosterStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeImportController extends Controller
{
    public function create(): View
    {
        return view('manager.employees.import', [
            'sorts' => RosterStatus::SORTS,
            'report' => session('import_report'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            // Alleen platte tekst; extensie én MIME-type gecontroleerd (OWASP A04/A08).
            'file' => ['required', 'file', 'max:1024', 'extensions:csv,txt', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel'],
            'sort' => ['required', Rule::in(array_keys(RosterStatus::SORTS))],
        ], [
            'file.extensions' => 'Upload een .csv-bestand (in Excel: Opslaan als → CSV).',
            'file.mimetypes' => 'Upload een .csv-bestand (in Excel: Opslaan als → CSV).',
        ]);

        $importer = new EmployeeCsvImporter(
            updateExisting: $request->boolean('update_existing'),
            sendInvites: $request->boolean('send_invites'),
        );

        try {
            $importer->import($request->file('file'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $created = count($importer->createdIds);
        $updated = count($importer->updatedIds);

        Audit::log('employees_imported', "Import: {$created} nieuw, {$updated} bijgewerkt, ".count($importer->failures).' overgeslagen');

        session()->flash('import_report', [
            'created' => $created,
            'updated' => $updated,
            'failures' => array_slice($importer->failures, 0, 100),
            'invites' => $request->boolean('send_invites'),
        ]);

        if ($created + $updated === 0) {
            return redirect()->route('manager.employees.import');
        }

        return redirect()
            ->route('manager.employees.index', ['sorteer' => $request->input('sort'), 'status' => 'alle'])
            ->with('imported_ids', array_merge($importer->createdIds, $importer->updatedIds))
            ->with('success', "Import klaar: {$created} nieuw, {$updated} bijgewerkt".(count($importer->failures) ? ', '.count($importer->failures).' regel(s) overgeslagen.' : '.'));
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBF"; // BOM zodat Excel de UTF-8 tekens goed toont
            echo "naam;email;personeelsnummer;functie;telefoon;contracturen\r\n";
            echo "Sanne de Vries;sanne.devries@voorbeeld.nl;SZ-2001;Zorgbeveiliger;0612345678;32\r\n";
            echo "Mohamed el Amrani;mohamed.elamrani@voorbeeld.nl;SZ-2002;Senior zorgbeveiliger;0687654321;36\r\n";
        }, 'medewerkers-import-voorbeeld.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
