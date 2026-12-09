<?php

namespace App\Http\Controllers;

use App\Models\Dialogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class OccurrenceController
{
    public function update(Request $request, int $dialogue, int $occurrence): JsonResponse
    {
        $validated = $request->validate(['severity' => ['required', 'integer', 'between:1,3']]);

        return $this->moderate($dialogue, $occurrence, (int) $validated['severity']);
    }

    public function destroy(int $dialogue, int $occurrence): JsonResponse
    {
        return $this->moderate($dialogue, $occurrence, null);
    }

    private function moderate(int $dialogueId, int $occurrenceId, ?int $severity): JsonResponse
    {
        return DB::transaction(function () use ($dialogueId, $occurrenceId, $severity) {
            $dialogue = Dialogue::lockForUpdate()->findOrFail($dialogueId);
            $occurrence = $dialogue->occurrences()->findOrFail($occurrenceId);

            if ($severity === null) {
                $occurrence->delete();
            } else {
                $occurrence->update(['severity' => $severity]);
            }

            $dialogue->refreshSeverity();

            return response()->json(['severity' => $severity, 'dialogue_severity' => $dialogue->severity]);
        }, attempts: 3);
    }
}
