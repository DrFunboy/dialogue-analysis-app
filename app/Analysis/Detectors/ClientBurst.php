<?php

namespace App\Analysis\Detectors;

use App\Analysis\ClientTurns;
use App\Analysis\Detector;
use App\Analysis\Finding;
use App\Models\Dialogue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class ClientBurst implements Detector
{
    public function detect(Dialogue $dialogue, Collection $messages, array $criteria, CarbonImmutable $asOf): iterable
    {
        foreach (ClientTurns::from($messages) as [$turn]) {
            if (count($turn) < $criteria['count']) {
                continue;
            }

            $qualifyingMessages = array_slice($turn, 0, $criteria['count']);
            yield new Finding($turn[0]->id, $qualifyingMessages[array_key_last($qualifyingMessages)]->sent_at, [
                'additional_message_ids' => array_map(fn ($message) => $message->id, array_slice($qualifyingMessages, 1)),
            ]);
        }
    }
}
