<?php

namespace App\Analysis;

use App\Models\Message;
use Illuminate\Support\Collection;

final class ClientTurns
{
    /** @param Collection<int, Message> $messages */
    public static function from(Collection $messages): iterable
    {
        $turn = [];

        foreach ($messages as $message) {
            if ($message->sender_role === 'client') {
                $turn[] = $message;
            } elseif ($turn !== []) {
                yield [$turn, $message];
                $turn = [];
            }
        }

        if ($turn !== []) {
            yield [$turn, null];
        }
    }
}
