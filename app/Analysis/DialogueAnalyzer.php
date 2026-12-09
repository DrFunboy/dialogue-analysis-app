<?php

namespace App\Analysis;

use App\Models\AnalysisRule;
use App\Models\Dialogue;
use App\Models\RuleOccurrence;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DialogueAnalyzer
{
    public function analyzeAll(CarbonImmutable $asOf): int
    {
        $rules = AnalysisRule::where('enabled', true)->orderBy('id')->get();
        $newOccurrences = 0;

        foreach (Dialogue::query()->select('id')->lazyById() as $dialogue) {
            $newOccurrences += $this->analyze($dialogue->id, $rules, $asOf);
        }

        return $newOccurrences;
    }

    /** @param Collection<int, AnalysisRule> $rules */
    private function analyze(int $dialogueId, Collection $rules, CarbonImmutable $asOf): int
    {
        return DB::transaction(function () use ($dialogueId, $rules, $asOf) {
            $dialogue = Dialogue::lockForUpdate()->findOrFail($dialogueId);
            $messages = $dialogue->messages()->where('sent_at', '<=', $asOf)
                ->orderBy('sent_at')->orderBy('id')->get();

            $created = 0;
            foreach ($rules as $rule) {
                foreach ($rule->type->detector()->detect($dialogue, $messages, $rule->criteria, $asOf) as $finding) {
                    $occurrence = RuleOccurrence::withTrashed()->firstOrCreate([
                        'dialogue_id' => $dialogueId,
                        'rule_id' => $rule->id,
                        'trigger_message_id' => $finding->messageId,
                    ], [
                        'rule_name' => $rule->name,
                        'rule_description' => $rule->description,
                        'rule_type' => $rule->type,
                        'criteria' => $rule->criteria,
                        'severity' => $rule->severity,
                        'evidence' => $finding->evidence,
                        'occurred_at' => $finding->occurredAt,
                        'detected_at' => now(),
                    ]);

                    $created += (int) $occurrence->wasRecentlyCreated;
                }
            }

            $dialogue->refreshSeverity();

            return $created;
        }, attempts: 3);
    }
}
