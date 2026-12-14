<?php

namespace App\Http\Controllers;

use App\Models\Payslip;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PayslipDownloadController extends Controller
{
    /**
     * Stuurt de (versleuteld opgeslagen) PDF alleen naar de eigenaar of een leidinggevende.
     */
    public function __invoke(Request $request, Payslip $payslip): Response
    {
        if (Gate::denies('view', $payslip)) {
            Audit::log('access_denied', 'Poging tot openen loonstrook #'.$payslip->id.' van iemand anders', $payslip);
            abort(404); // 404 i.p.v. 403: verraad niet dat het ID bestaat.
        }

        $disk = Storage::disk('local');
        abort_unless($disk->exists($payslip->file_path), 404);

        $pdf = Crypt::decryptString($disk->get($payslip->file_path));

        abort_unless(hash_equals($payslip->file_hash, hash('sha256', $pdf)), 410, 'Bestand is beschadigd.');

        if ($request->user()->id === $payslip->user_id && $payslip->viewed_at === null) {
            $payslip->forceFill(['viewed_at' => now()])->save();
        }

        Audit::log('payslip_downloaded', 'Loonstrook '.$payslip->periodLabel().' geopend', $payslip);

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$payslip->downloadName().'"',
            'Content-Length' => (string) strlen($pdf),
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
