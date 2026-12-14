<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Support\Audit;
use App\Support\ShiftRules;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Drag & drop endpoint (JSON). Verplaatst een dienst naar een ander tijdstip, andere dag/week
 * of andere medewerker, of verlengt/verkort hem per halfuur.
 * Alle planningsregels worden op de server opnieuw gecontroleerd; de browser is nooit leidend.
 */
class ShiftMoveController extends Controller
{
    public function __invoke(Request $request, Shift $shift): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'starts_at' => ['required', 'date_format:Y-m-d H:i', 'after_or_equal:2020-01-01', 'before:2100-01-01'],
            'ends_at' => ['required', 'date_format:Y-m-d H:i', 'after:starts_at'],
            'user_id' => ['present', 'nullable', 'integer'],
            // Alleen bij "ongedaan maken": de oorspronkelijke pauze terugzetten.
            'break_minutes' => ['sometimes', 'integer', 'min:0', 'max:180'],
            // Optimistic locking: voorkomt dat je een wijziging van een collega overschrijft.
            'version' => ['required', 'string', 'max:40'],
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        if ($request->input('version') !== $this->version($shift)) {
            return response()->json([
                'message' => 'Deze dienst is intussen door iemand anders gewijzigd. Vernieuw de pagina.',
                'shift' => $this->payload($shift),
            ], 409);
        }

        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $request->input('starts_at'));
        $end = CarbonImmutable::createFromFormat('Y-m-d H:i', $request->input('ends_at'));
        $userId = $request->input('user_id') !== null ? (int) $request->input('user_id') : null;

        $newBreak = $request->has('break_minutes') ? (int) $request->input('break_minutes') : (int) $shift->break_minutes;
        $problems = ShiftRules::problems($userId, $start, $end, $newBreak, $shift);

        // Pauze past niet meer na inkorten? Dan pauze verkleinen i.p.v. weigeren (max. halve dienst).
        if (isset($problems['break_minutes'])) {
            unset($problems['break_minutes']);
            $newBreak = (int) min($newBreak, intdiv((int) $start->diffInMinutes($end), 2));
        }

        if ($problems) {
            return response()->json(['message' => reset($problems)], 422);
        }

        $before = [
            'starts_at' => $shift->starts_at->format('Y-m-d H:i'),
            'ends_at' => $shift->ends_at->format('Y-m-d H:i'),
            'user_id' => $shift->user_id,
            'break_minutes' => $shift->break_minutes,
        ];

        $shift->forceFill([
            'starts_at' => $start,
            'ends_at' => $end,
            'user_id' => $userId,
            'break_minutes' => $newBreak,
        ])->save();
        $shift->load(['user', 'location']);

        Audit::log('shift_moved', sprintf('%s → %s %s (%s)',
            $before['starts_at'].'–'.substr($before['ends_at'], -5),
            $shift->starts_at->format('Y-m-d'),
            $shift->timeRange(),
            $shift->user?->name ?? 'open dienst'
        ), $shift);

        return response()->json([
            'message' => 'Dienst opgeslagen: '.$shift->starts_at->translatedFormat('D j M').', '.$shift->timeRange().($shift->user ? ' ('.$shift->user->firstName().')' : ' (open dienst)').'.',
            'shift' => $this->payload($shift),
            'undo' => $before,
        ]);
    }

    private function version(Shift $shift): string
    {
        return (string) $shift->updated_at?->getTimestamp();
    }

    /** @return array<string, mixed> */
    private function payload(Shift $shift): array
    {
        return [
            'id' => $shift->id,
            'starts_at' => $shift->starts_at->format('Y-m-d H:i'),
            'ends_at' => $shift->ends_at->format('Y-m-d H:i'),
            'user_id' => $shift->user_id,
            'break_minutes' => $shift->break_minutes,
            'time' => $shift->timeRange(),
            'hours' => str_replace('.', ',', (string) $shift->netHours()),
            'version' => $this->version($shift),
            'published' => $shift->isPublished(),
        ];
    }
}
