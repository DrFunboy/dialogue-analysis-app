<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dialogues', function (Blueprint $table) {
            $table->id();
            $table->string('demo_key')->nullable()->unique();
            $table->string('subject');
            $table->string('client_name');
            $table->string('manager_name');
            $table->string('result', 12)->nullable();
            $table->timestampTz('result_at')->nullable();
            $table->smallInteger('severity')->nullable();
            $table->timestampsTz();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dialogue_id')->constrained()->cascadeOnDelete();
            $table->string('sender_role', 12);
            $table->text('body');
            $table->timestampTz('sent_at');
            $table->unique(['dialogue_id', 'id']);
            $table->index(['dialogue_id', 'sent_at', 'id']);
        });

        DB::statement("ALTER TABLE dialogues ADD CONSTRAINT dialogues_result_check CHECK (
            (result IS NULL AND result_at IS NULL)
            OR (result IS NOT NULL AND result IN ('purchased', 'lost') AND result_at IS NOT NULL)
        )");
        DB::statement('ALTER TABLE dialogues ADD CONSTRAINT dialogues_severity_check CHECK (severity BETWEEN 1 AND 3)');
        DB::statement("ALTER TABLE messages ADD CONSTRAINT messages_role_check CHECK (sender_role IN ('client', 'manager'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('dialogues');
    }
};
