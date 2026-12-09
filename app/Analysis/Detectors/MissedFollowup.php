<?php

namespace App\Analysis\Detectors;

use App\Analysis\Detector;
use App\Analysis\Finding;
use App\Analysis\PhraseMatcher;
use App\Models\Dialogue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class MissedFollowup implements Detector
{
    public function detect(Dialogue $dialogue, Collection $messages, array $criteria, CarbonImmutable $asOf): iterable
    {
        if ($dialogue->result_at !== null && $dialogue->result_at->lte($asOf)) {
            return;
        }

        $managerMessages = $messages->where('sender_role', 'manager')->values();
        foreach ($managerMessages as $index => $message) {
            $next = $managerMessages->get($index + 1);
            $end = $next?->sent_at ?? $asOf;
            $deadline = $message->sent_at->addHours($criteria['hours']);

            if ($end->lte($deadline)) {
                continue;
            }

            $matches = PhraseMatcher::matching($message->body, $criteria['phrases']);
            if ($matches !== []) {
                yield new Finding($message->id, $deadline, [
                    'matched_phrases' => $matches,
                    'response_message_id' => $next?->id,
                    'wait_seconds' => $end->getTimestamp() - $message->sent_at->getTimestamp(),
                    'evaluated_until' => $end->toIso8601String(),
                ]);
            }
        }
    }
}
