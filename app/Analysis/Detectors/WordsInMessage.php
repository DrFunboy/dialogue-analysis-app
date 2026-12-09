<?php

namespace App\Analysis\Detectors;

use App\Analysis\Detector;
use App\Analysis\Finding;
use App\Analysis\PhraseMatcher;
use App\Models\Dialogue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final readonly class WordsInMessage implements Detector
{
    public function __construct(private string $senderRole) {}

    public function detect(Dialogue $dialogue, Collection $messages, array $criteria, CarbonImmutable $asOf): iterable
    {
        foreach ($messages->where('sender_role', $this->senderRole) as $message) {
            $matches = PhraseMatcher::matching($message->body, $criteria['phrases']);
            if ($matches !== []) {
                yield new Finding($message->id, $message->sent_at, ['matched_phrases' => $matches]);
            }
        }
    }
}
