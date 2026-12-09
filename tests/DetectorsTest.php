<?php

namespace Tests;

use App\Analysis\Detectors\ClientSilence;
use App\Analysis\Detectors\ResponseDelay;
use App\Analysis\PhraseMatcher;
use App\Models\Dialogue;
use App\Models\Message;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\TestCase;

final class DetectorsTest extends TestCase
{
    public function test_waiting_counts_from_first_client_message_and_requires_exceeding_threshold(): void
    {
        $at = CarbonImmutable::parse('2026-12-09T12:00:00Z');
        $first = new Message(['id' => 1, 'sender_role' => 'client', 'sent_at' => $at->subMinutes(30)]);
        $next = new Message(['id' => 2, 'sender_role' => 'client', 'sent_at' => $at->subMinute()]);
        $detector = new ResponseDelay;
        $dialogue = new Dialogue;

        $messages = collect([$first, $next]);
        $this->assertCount(0, iterator_to_array($detector->detect($dialogue, $messages, ['minutes' => 30], $at)));

        $reply = new Message(['id' => 3, 'sender_role' => 'manager', 'sent_at' => $at->addSecond()]);
        [$finding] = iterator_to_array($detector->detect($dialogue, $messages->push($reply), ['minutes' => 30], $at->addSecond()));
        $this->assertSame(1, $finding->messageId);
        $this->assertSame(3, $finding->evidence['response_message_id']);
        $this->assertSame(1801, $finding->evidence['wait_seconds']);
    }

    public function test_silence_reaches_threshold_and_skips_dialogue_with_later_result(): void
    {
        $at = CarbonImmutable::parse('2026-12-09T12:00:00Z');
        $message = new Message(['id' => 1, 'sender_role' => 'client', 'sent_at' => $at->subDay()]);
        $detector = new ClientSilence;

        $this->assertCount(1, iterator_to_array($detector->detect(new Dialogue, collect([$message]), ['hours' => 24], $at)));

        $closed = new Dialogue(['result' => 'lost', 'result_at' => $at->subHour()]);
        $this->assertCount(0, iterator_to_array($detector->detect($closed, collect([$message]), ['hours' => 24], $at)));
    }

    public function test_word_matching_uses_unicode_boundaries_and_literal_phrases(): void
    {
        $this->assertSame([], PhraseMatcher::matching('Это недорогой тариф.', ['дорогой']));
        $this->assertSame(['Слишком   дорого'], PhraseMatcher::matching('Слишком   дорого!', ['слишком дорого', 'дорог']));
    }
}
