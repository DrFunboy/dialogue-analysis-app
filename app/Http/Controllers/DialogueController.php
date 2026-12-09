<?php

namespace App\Http\Controllers;

use App\Models\Dialogue;
use Illuminate\View\View;

final class DialogueController
{
    public function index(): View
    {
        $dialogues = Dialogue::withCount('occurrences')->withMax('messages', 'sent_at')
            ->orderByRaw('severity DESC NULLS LAST')
            ->orderByRaw('messages_max_sent_at DESC NULLS LAST')
            ->orderBy('id')->get();

        return view('app', ['page' => [
            'view' => 'dialogues',
            'dialogues' => $dialogues->map(fn (Dialogue $dialogue) => $dialogue->only([
                'id', 'subject', 'client_name', 'manager_name', 'result', 'severity',
                'occurrences_count', 'messages_max_sent_at',
            ])),
        ]]);
    }

    public function show(Dialogue $dialogue): View
    {
        return view('app', ['page' => [
            'view' => 'dialogue',
            'dialogue' => $dialogue->only(['id', 'subject', 'client_name', 'manager_name', 'result', 'result_at', 'severity']),
            'messages' => $dialogue->messages()->orderBy('sent_at')->orderBy('id')
                ->get(['id', 'sender_role', 'body', 'sent_at']),
            'occurrences' => $dialogue->occurrences()->orderByDesc('severity')->orderBy('occurred_at')->orderBy('id')->get(),
        ]]);
    }
}
