<?php

namespace Database\Seeders;

use App\Analysis\DialogueAnalyzer;
use App\Analysis\RuleType;
use App\Models\AnalysisRule;
use App\Models\Dialogue;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DatabaseSeeder extends Seeder
{
    public const ANALYSIS_AT = '2026-12-09T12:00:00Z';

    public function run(DialogueAnalyzer $analyzer): void
    {
        DB::transaction(function () use ($analyzer) {
            if (!User::query()->exists()) {
                User::create([
                    'name' => 'Модератор',
                    'email' => config('dialogues.demo_email'),
                    'password' => config('dialogues.demo_password'),
                ]);
            }

            foreach ($this->rules() as $key => [$type, $name, $description, $severity, $criteria]) {
                AnalysisRule::firstOrCreate(['demo_key' => $key], compact('type', 'name', 'description', 'severity', 'criteria'));
            }

            $hasNewDialogues = false;
            foreach ($this->dialogues() as $key => [$subject, $client, $manager, $start, $result, $resultOffset, $messages]) {
                $base = CarbonImmutable::parse($start);
                $dialogue = Dialogue::firstOrCreate(['demo_key' => $key], [
                    'subject' => $subject,
                    'client_name' => $client,
                    'manager_name' => $manager,
                    'result' => $result,
                    'result_at' => $resultOffset === null ? null : $base->addMinutes($resultOffset),
                ]);

                if (!$dialogue->wasRecentlyCreated) {
                    continue;
                }

                $hasNewDialogues = true;
                foreach ($messages as [$offset, $role, $body]) {
                    $dialogue->messages()->create([
                        'sender_role' => $role,
                        'body' => $body,
                        'sent_at' => $base->addMinutes($offset),
                    ]);
                }
            }

            if ($hasNewDialogues) {
                $analyzer->analyzeAll(CarbonImmutable::parse(self::ANALYSIS_AT));
            }
        });
    }

    private function rules(): array
    {
        return [
            'delay' => [RuleType::ResponseDelay, 'Долгий ответ менеджера', 'Помогает находить переписки, в которых клиент долго ждал первого ответа.', 2, ['minutes' => 30]],
            'client-language' => [RuleType::ClientWords, 'Недопустимые фразы клиента', 'Помогает заметить конфликтную переписку и вовремя подключить модератора.', 2, ['phrases' => ['вы мошенники', 'обманщики']]],
            'manager-language' => [RuleType::ManagerWords, 'Недопустимые фразы сотрудника', 'Отмечает формулировки, которые стоит обсудить при проверке качества общения.', 3, ['phrases' => ['сами разбирайтесь', 'это ваши проблемы']]],
            'escalation' => [RuleType::ClientWords, 'Запрос на эскалацию', 'Отмечает просьбы клиента подключить руководителя или принять жалобу.', 3, ['phrases' => ['позовите руководителя', 'хочу подать жалобу']]],
            'silence' => [RuleType::ClientSilence, 'Прекращение общения', 'Показывает диалоги, в которых давно не было сообщения клиента.', 2, ['hours' => 24]],
            'burst' => [RuleType::ClientBurst, 'Несколько сообщений до ответа', 'Выделяет серии сообщений, на которые ещё не ответил менеджер.', 2, ['count' => 3]],
            'followup' => [RuleType::MissedFollowup, 'Менеджер обещал ответить', 'Помогает заметить обещания, после которых менеджер долго не выходил на связь.', 2, ['hours' => 24, 'phrases' => ['уточню и вернусь с ответом', 'проверю и отпишусь']]],
        ];
    }

    private function dialogues(): array
    {
        return [
            'sale' => ['Подключение команды', 'Алина Морозова', 'Мария Иванова', '2026-12-09T09:30:00Z', 'purchased', 40, [
                [0, 'client', 'Добрый день! Хотим подключить тариф для команды из восьми человек.'],
                [3, 'manager', 'Здравствуйте, Алина! Для восьми пользователей подойдёт командный тариф. Могу сразу выставить счёт.'],
                [8, 'client', 'Отлично, выставляйте на нашу компанию.'],
                [11, 'manager', 'Счёт отправила. После оплаты пришлю инструкции для команды.'],
                [35, 'client', 'Оплатили. Спасибо за помощь!'],
            ]],
            'decline' => ['Пилот для отдела продаж', 'Денис Кравцов', 'Артём Волков', '2026-12-08T10:00:00Z', 'lost', 30, [
                [0, 'client', 'Можно протестировать продукт в отделе продаж?'],
                [4, 'manager', 'Да, есть пробный доступ на две недели. Могу настроить его к понедельнику.'],
                [21, 'client', 'Пока отказались от пилота. Вернёмся к вопросу в следующем квартале.'],
                [24, 'manager', 'Понял, Денис. Спасибо, что сообщили.'],
            ]],
            'objection' => ['Сравнение условий подписки', 'Виктория Лебедева', 'Мария Иванова', '2026-12-09T08:00:00Z', 'purchased', 70, [
                [0, 'client', 'У конкурентов дешевле. Почему у вас такая разница в цене?'],
                [6, 'manager', 'В стоимость включены перенос данных и обучение команды. Могу показать расчёт по вашим пользователям.'],
                [16, 'client', 'Пришлите расчёт, пожалуйста. Перенос действительно важен.'],
                [26, 'manager', 'Отправила расчёт с отдельными строками по сопровождению и подписке.'],
                [65, 'client', 'Решили оформить. Спасибо за подробности.'],
            ]],
            'silence' => ['Запрос на корпоративное внедрение', 'Сергей Ким', 'Артём Волков', '2026-12-08T08:00:00Z', null, null, [
                [0, 'client', 'Готов обсудить корпоративное внедрение, если есть интеграция с нашей CRM.'],
                [7, 'manager', 'Интеграция есть. Подскажите, пожалуйста, версию CRM, чтобы мы проверили совместимость.'],
            ]],
            'delay' => ['Срок подключения пробного доступа', 'Ирина Белова', 'Мария Иванова', '2026-12-09T07:30:00Z', 'purchased', 73, [
                [0, 'client', 'Подскажите, можно начать пробный период уже сегодня?'],
                [47, 'manager', 'Да, доступ уже активировала. Приглашение должно быть на почте.'],
                [66, 'client', 'Всё получилось. Давайте сразу оформим подписку на месяц.'],
                [70, 'manager', 'Готово, подписка активна.'],
            ]],
            'burst' => ['Не пришло приглашение', 'Олег Серов', 'Артём Волков', '2026-12-09T10:00:00Z', 'purchased', 25, [
                [0, 'client', 'Не получил приглашение на почту.'],
                [2, 'client', 'Проверил спам, там тоже ничего нет.'],
                [4, 'client', 'Можете отправить приглашение повторно?'],
                [8, 'manager', 'Извините за неудобство. Письмо отправил повторно, проверьте сейчас.'],
                [19, 'client', 'Письмо пришло. Подписку оформили.'],
            ]],
            'promise' => ['Проверка условий интеграции', 'Наталья Орлова', 'Мария Иванова', '2026-12-08T08:00:00Z', null, null, [
                [0, 'client', 'Подскажите, поддерживается ли импорт из нашего старого формата?'],
                [6, 'manager', 'Уточню и вернусь с ответом.'],
                [1650, 'client', 'Добрый день! Появилась информация по импорту?'],
            ]],
            'complaint' => ['Жалоба на условия продления', 'Михаил Романов', 'Артём Волков', '2026-12-09T10:45:00Z', 'lost', 30, [
                [0, 'client', 'В счёте появились дополнительные услуги. Хочу понять, откуда они взялись.'],
                [3, 'manager', 'Это опции прошлого периода. Если нужна детализация, сами разбирайтесь в личном кабинете.'],
                [5, 'client', 'Позовите руководителя, пожалуйста. Я хочу подать жалобу.'],
                [12, 'manager', 'Передал обращение руководителю. С вами свяжутся сегодня.'],
                [24, 'client', 'Продлевать подписку не будем.'],
            ]],
        ];
    }
}
