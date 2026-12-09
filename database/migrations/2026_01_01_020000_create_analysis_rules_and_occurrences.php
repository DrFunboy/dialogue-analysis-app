<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_rules', function (Blueprint $table) {
            $table->id();
            $table->string('demo_key')->nullable()->unique();
            $table->string('type', 32);
            $table->string('name', 120);
            $table->text('description');
            $table->smallInteger('severity');
            $table->jsonb('criteria');
            $table->boolean('enabled')->default(true);
            $table->timestampsTz();
        });

        Schema::create('rule_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rule_id')->constrained('analysis_rules')->restrictOnDelete();
            $table->foreignId('dialogue_id')->constrained()->restrictOnDelete();
            $table->foreignId('trigger_message_id');
            $table->string('rule_name', 120);
            $table->text('rule_description');
            $table->string('rule_type', 32);
            $table->jsonb('criteria');
            $table->smallInteger('severity');
            $table->jsonb('evidence');
            $table->timestampTz('occurred_at');
            $table->timestampTz('detected_at');
            $table->softDeletesTz();
            $table->unique(['dialogue_id', 'rule_id', 'trigger_message_id'], 'rule_occurrences_identity_unique');
            $table->foreign(['dialogue_id', 'trigger_message_id'], 'rule_occurrences_dialogue_message_fk')
                ->references(['dialogue_id', 'id'])->on('messages')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE analysis_rules ADD CONSTRAINT analysis_rules_severity_check CHECK (severity BETWEEN 1 AND 3)');
        DB::statement('ALTER TABLE rule_occurrences ADD CONSTRAINT rule_occurrences_severity_check CHECK (severity BETWEEN 1 AND 3)');
    }

    public function down(): void
    {
        Schema::dropIfExists('rule_occurrences');
        Schema::dropIfExists('analysis_rules');
    }
};
