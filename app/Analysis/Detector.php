<?php

namespace App\Analysis;

use App\Models\Dialogue;
use App\Models\Message;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

interface Detector
{
    /**
     * @param Collection<int, Message> $messages Sorted by sent_at and id.
     * @return iterable<Finding>
     */
    public function detect(Dialogue $dialogue, Collection $messages, array $criteria, CarbonImmutable $asOf): iterable;
}
