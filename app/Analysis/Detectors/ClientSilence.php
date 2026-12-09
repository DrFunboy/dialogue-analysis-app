<?php

namespace App\Analysis\Detectors;

use App\Analysis\Detector;
use App\Analysis\Finding;
use App\Models\Dialogue;
use App\Models\Message;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class ClientSilence implements Detector
{
    public function detect(Dialogue $dialogue, Collection $messages, array $criteria, CarbonImmutable $asOf): iterable
    {
        /** @var Message|null $lastClient */
        $lastClient = $messages->last(fn (Message $message): bool => $message->sender_role === 'client');

        if ($lastClient === null || (
            $dialogue->result_at !== null && $dialogue->result_at->lte($asOf)
            && $dialogue->result_at->gt($lastClient->sent_at)
        )) {
            return;
        }

        $threshold = $lastClient->sent_at->addHours($criteria['hours']);
        if ($asOf->gte($threshold)) {
            yield new Finding($lastClient->id, $threshold, [
                'wait_seconds' => $asOf->getTimestamp() - $lastClient->sent_at->getTimestamp(),
                'evaluated_until' => $asOf->toIso8601String(),
            ]);
        }
    }
}
