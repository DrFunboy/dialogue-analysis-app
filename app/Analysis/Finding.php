<?php

namespace App\Analysis;

use Carbon\CarbonImmutable;

final readonly class Finding
{
    public function __construct(
        public int $messageId,
        public CarbonImmutable $occurredAt,
        public array $evidence,
    ) {}
}
