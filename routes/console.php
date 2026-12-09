<?php

use App\Analysis\DialogueAnalyzer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;

Artisan::command('dialogues:analyze {--as-of= : Время оценки ISO 8601}', function (DialogueAnalyzer $analyzer) {
    $time = $this->option('as-of');
    try {
        $asOf = $time === null ? CarbonImmutable::now('UTC') : CarbonImmutable::parse($time, 'UTC')->utc();
    } catch (\Carbon\Exceptions\InvalidFormatException) {
        $this->error('Укажите корректное время оценки.');

        return 1;
    }

    $this->info('Новых нарушений: '.$analyzer->analyzeAll($asOf));

    return 0;
})->purpose('Проанализировать все диалоги и сохранить новые нарушения');

Artisan::command('reviewer:create {email}', function () {
    if (User::query()->exists()) {
        $this->error('Учётная запись уже существует.');

        return 1;
    }

    $email = $this->argument('email');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $this->error('Укажите корректный адрес электронной почты.');

        return 1;
    }

    $password = $this->secret('Пароль (12–72 байта)');
    if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
        $this->error('Укажите пароль длиной от 12 до 72 байт.');

        return 1;
    }

    User::create(['name' => 'Модератор', 'email' => $email, 'password' => $password]);
    $this->info('Учётная запись создана.');

    return 0;
})->purpose('Создать учётную запись модератора для запуска без демоданных');
