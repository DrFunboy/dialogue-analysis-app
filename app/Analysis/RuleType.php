<?php

namespace App\Analysis;

use App\Analysis\Detectors\ClientBurst;
use App\Analysis\Detectors\ClientSilence;
use App\Analysis\Detectors\MissedFollowup;
use App\Analysis\Detectors\ResponseDelay;
use App\Analysis\Detectors\WordsInMessage;

enum RuleType: string
{
    case ResponseDelay = 'response_delay';
    case ClientWords = 'client_words';
    case ManagerWords = 'manager_words';
    case ClientSilence = 'client_silence';
    case ClientBurst = 'client_burst';
    case MissedFollowup = 'missed_followup';

    public function label(): string
    {
        return match ($this) {
            self::ResponseDelay => 'Ожидание ответа менеджера',
            self::ClientWords => 'Сообщение клиента содержит фразу',
            self::ManagerWords => 'Сообщение сотрудника содержит фразу',
            self::ClientSilence => 'Прекращение общения',
            self::ClientBurst => 'Серия сообщений клиента',
            self::MissedFollowup => 'Обещание вернуться с ответом',
        };
    }

    public function fields(): array
    {
        $minutes = ['label' => 'Порог ожидания, мин', 'kind' => 'number', 'min' => 1, 'max' => 10080, 'default' => 30];
        $hours = ['label' => 'Порог ожидания, ч', 'kind' => 'number', 'min' => 1, 'max' => 720, 'default' => 24];
        $phrases = ['label' => 'Слова и фразы, по одной на строку', 'kind' => 'phrases'];

        return match ($this) {
            self::ResponseDelay => ['minutes' => $minutes],
            self::ClientWords, self::ManagerWords => ['phrases' => $phrases],
            self::ClientSilence => ['hours' => $hours],
            self::ClientBurst => ['count' => ['label' => 'Число сообщений подряд', 'kind' => 'number', 'min' => 2, 'max' => 50, 'default' => 3]],
            self::MissedFollowup => ['phrases' => $phrases, 'hours' => $hours],
        };
    }

    public function detector(): Detector
    {
        return match ($this) {
            self::ResponseDelay => new ResponseDelay,
            self::ClientWords => new WordsInMessage('client'),
            self::ManagerWords => new WordsInMessage('manager'),
            self::ClientSilence => new ClientSilence,
            self::ClientBurst => new ClientBurst,
            self::MissedFollowup => new MissedFollowup,
        };
    }

    public static function catalog(): array
    {
        return array_map(
            fn (self $type) => ['value' => $type->value, 'label' => $type->label(), 'fields' => $type->fields()],
            self::cases(),
        );
    }
}
