<?php

namespace App\Analysis\Detectors;

use App\Analysis\ClientTurns;
use App\Analysis\Detector;
use App\Analysis\Finding;
use App\Models\Dialogue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class ResponseDelay implements Detector
{
    public function detect(Dialogue $dialogue, Collection $messages, array $criteria, CarbonImmutable $asOf): iterable
    {
        foreach (ClientTurns::from($messages) as [$turn, $response]) {
            $first = $turn[0];
            $closed = $dialogue->result_at !== null
                && $dialogue->result_at->gt($first->sent_at) && $dialogue->result_at->lte($asOf);
            $end = $response?->sent_at ?? ($closed ? $dialogue->result_at : $asOf);
            $threshold = $first->sent_at->addMinutes($criteria['minutes']);

            if ($end->lte($threshold)) {
                continue;
            }

            yield new Finding($first->id, $threshold, [
                'response_message_id' => $response?->id,
                'wait_seconds' => $end->getTimestamp() - $first->sent_at->getTimestamp(),
                'evaluated_until' => $end->toIso8601String(),
                'ended_by_result' => $response === null && $closed,
            ]);
        }
    }
}
