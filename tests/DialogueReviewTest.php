<?php

namespace Tests;

use App\Analysis\DialogueAnalyzer;
use App\Analysis\RuleType;
use App\Models\AnalysisRule;
use App\Models\Dialogue;
use App\Models\RuleOccurrence;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

final class DialogueReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_authentication_and_seeded_review_pages(): void
    {
        $this->seed();
        $this->withoutVite();
        $this->get('/dialogues')->assertRedirect('/login');
        $this->get('/rules')->assertRedirect('/login');
        $this->postJson('/rules', [])->assertUnauthorized();

        $this->post('/login', ['email' => 'reviewer@example.test', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'reviewer@example.test', 'password' => 'DialogueDemo2026'])
            ->assertRedirect('/rules');

        $this->get('/dialogues')->assertOk()->assertViewHas('page', fn (array $page) => $page['dialogues']->count() === 8);
        $dialogue = Dialogue::where('demo_key', 'delay')->firstOrFail();
        $this->get('/dialogues/'.$dialogue->id)->assertOk()
            ->assertViewHas('page', fn (array $page) => $page['occurrences']->sole()->evidence['wait_seconds'] === 2820);
        $this->get('/rules')->assertOk();
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/dialogues')->assertRedirect('/login');
    }

    public function test_moderation_and_original_criterion_survive_reanalysis(): void
    {
        $this->seed();
        $this->actingAs(User::sole());

        $dialogue = Dialogue::where('demo_key', 'delay')->firstOrFail();
        $other = Dialogue::where('demo_key', 'sale')->firstOrFail();
        $occurrence = $dialogue->occurrences()->sole();
        $url = '/dialogues/'.$dialogue->id.'/occurrences/'.$occurrence->id;
        $asOf = CarbonImmutable::parse(DatabaseSeeder::ANALYSIS_AT);

        $this->patchJson('/dialogues/'.$other->id.'/occurrences/'.$occurrence->id, ['severity' => 1])->assertNotFound();
        $this->patchJson($url, ['severity' => 4])->assertUnprocessable();
        $this->patchJson($url, ['severity' => 1, 'criteria' => ['minutes' => 1]])
            ->assertOk()->assertJson(['severity' => 1, 'dialogue_severity' => 1]);

        $rule = AnalysisRule::findOrFail($occurrence->rule_id);
        $this->patchJson('/rules/'.$rule->id, [
            'name' => 'Обновлённое правило',
            'description' => 'Проверка исторического снимка.',
            'severity' => 3,
            'criteria' => ['minutes' => 60],
        ])->assertOk()->assertJsonPath('criteria.minutes', 60);
        app(DialogueAnalyzer::class)->analyzeAll($asOf);
        $occurrence->refresh();
        $this->assertSame(1, $occurrence->severity);
        $this->assertSame(['minutes' => 30], $occurrence->criteria);
        $this->assertSame('Долгий ответ менеджера', $occurrence->rule_name);

        $this->deleteJson($url)->assertOk()->assertJsonPath('dialogue_severity', null);
        $this->assertSoftDeleted($occurrence);

        $rule->update(['criteria' => ['minutes' => 30]]);
        app(DialogueAnalyzer::class)->analyzeAll($asOf);

        $this->assertSame(0, $dialogue->occurrences()->count());
        $this->assertSame(1, RuleOccurrence::withTrashed()->where('dialogue_id', $dialogue->id)->count());
        $this->assertNull($dialogue->fresh()->severity);
    }

    public function test_dialogue_severity_is_the_highest_remaining_occurrence(): void
    {
        $this->seed();
        $this->actingAs(User::sole());
        $dialogue = Dialogue::where('demo_key', 'complaint')->firstOrFail();
        [$first, $second] = $dialogue->occurrences()->orderBy('id')->get()->all();

        $this->patchJson('/dialogues/'.$dialogue->id.'/occurrences/'.$first->id, ['severity' => 1])
            ->assertOk()->assertJsonPath('dialogue_severity', 3);
        $this->deleteJson('/dialogues/'.$dialogue->id.'/occurrences/'.$second->id)
            ->assertOk()->assertJsonPath('dialogue_severity', 1);
    }


    public function test_only_enabled_rules_create_new_findings(): void
    {
        $this->seed();
        $this->actingAs(User::sole());
        $at = CarbonImmutable::parse(DatabaseSeeder::ANALYSIS_AT);

        $response = $this->postJson('/rules', [
            'type' => RuleType::ClientWords->value,
            'name' => 'Тестовое совпадение',
            'description' => 'Проверяет новое правило.',
            'severity' => 3,
            'criteria' => ['phrases' => ['позовите руководителя']],
        ])->assertCreated()->assertJsonPath('enabled', true);
        $ruleId = $response->json('id');
        $analyzer = app(DialogueAnalyzer::class);

        $this->patchJson('/rules/'.$ruleId.'/enabled', ['enabled' => false])->assertOk();
        $this->assertSame(0, $analyzer->analyzeAll($at));

        $this->patchJson('/rules/'.$ruleId.'/enabled', ['enabled' => true])->assertOk();
        $this->assertSame(1, $analyzer->analyzeAll($at));
        $this->assertSame(['Позовите руководителя'], RuleOccurrence::where('rule_id', $ruleId)->sole()->evidence['matched_phrases']);
        $this->assertSame(0, $analyzer->analyzeAll($at));
    }
}
