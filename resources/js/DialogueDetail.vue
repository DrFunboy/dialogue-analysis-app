<script setup>
import { computed, ref } from 'vue';
import { send } from './api.js';
import { duration, formatDate, outcomes, severities } from './format.js';
import SeverityBadge from './SeverityBadge.vue';

const props = defineProps({ page: { type: Object, required: true } });
const dialogue = ref({ ...props.page.dialogue });
const occurrences = ref([...props.page.occurrences]);
const pending = ref(null);
const error = ref('');
const ordered = computed(() => [...occurrences.value].sort((a, b) => b.severity - a.severity || a.occurred_at.localeCompare(b.occurred_at) || a.id - b.id));

function explanation({ rule_type: type, evidence, criteria }) {
    const wait = duration(evidence.wait_seconds);
    switch (type) {
        case 'response_delay': {
            if (evidence.response_message_id) return 'Менеджер ответил через ' + wait + ' при пороге ' + criteria.minutes + ' мин.';
            if (evidence.ended_by_result) return 'К завершению диалога клиент ждал ответа ' + wait + ' при пороге ' + criteria.minutes + ' мин.';
            return 'На момент анализа клиент ждал ответа ' + wait + ' при пороге ' + criteria.minutes + ' мин.';
        }
        case 'client_silence':
            return 'На момент анализа от клиента не было сообщений ' + wait + ' при пороге ' + criteria.hours + ' ч.';
        case 'client_burst':
            return 'Клиент отправил подряд не менее ' + (evidence.additional_message_ids.length + 1) + ' сообщений без ответа.';
        case 'missed_followup':
            return 'После обещания ответить прошло ' + wait + ' при пороге ' + criteria.hours + ' ч.';
        default:
            return 'Совпадение: ' + evidence.matched_phrases.map(phrase => '«' + phrase + '»').join(', ') + '.';
    }
}

function evidenceLinks(item) {
    const title = {
        response_delay: 'Начало ожидания', client_silence: 'Последнее сообщение клиента',
        client_burst: 'Первое сообщение серии', missed_followup: 'Обещание менеджера',
    }[item.rule_type] ?? 'Сообщение с совпадением';

    const links = [{ id: item.trigger_message_id, label: title }];
    if (item.evidence.response_message_id) {
        links.push({ id: item.evidence.response_message_id, label: 'Ответ менеджера' });
    }
    for (const id of item.evidence.additional_message_ids ?? []) {
        links.push({ id, label: 'Сообщение №' + id });
    }
    return links;
}

async function moderate(item, severity, select = null) {
    if (severity === null && !window.confirm('Удалить нарушение из карточки диалога?')) return;

    error.value = '';
    pending.value = item.id;
    try {
        const url = '/dialogues/' + dialogue.value.id + '/occurrences/' + item.id;
        const result = await send(url, severity === null ? 'DELETE' : 'PATCH', severity === null ? undefined : { severity });
        dialogue.value.severity = result.dialogue_severity;
        if (severity === null) {
            occurrences.value = occurrences.value.filter(other => other.id !== item.id);
        } else {
            item.severity = result.severity;
        }
    } catch (problem) {
        error.value = problem.message;
        if (select) select.value = item.severity;
    } finally {
        pending.value = null;
    }
}
</script>

<template>
    <a class="back-link" href="/dialogues">← Все диалоги</a>
    <header class="page-heading detail-heading">
        <div>
            <h1 class="page-title">{{ dialogue.subject }}</h1>
            <p class="page-subtitle">{{ dialogue.client_name }} · {{ dialogue.manager_name }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <span class="result-pill" :class="'result-' + (dialogue.result ?? 'open')">{{ outcomes[dialogue.result] ?? 'Открыт' }}</span>
            <SeverityBadge :value="dialogue.severity" />
        </div>
    </header>

    <div class="row g-4 align-items-start">
        <section class="col-xl-7" aria-labelledby="messages-heading">
            <div class="surface">
                <div class="panel-heading">
                    <h2 id="messages-heading">Переписка</h2>
                    <span class="text-secondary small">UTC</span>
                </div>
                <p v-if="dialogue.result_at" class="thread-result mb-0">Результат зафиксирован {{ formatDate(dialogue.result_at) }} UTC</p>
                <ol v-if="page.messages.length" class="thread mb-0">
                    <li v-for="message in page.messages" :key="message.id" :id="'message-' + message.id"
                        class="thread-message" :class="'from-' + message.sender_role" tabindex="-1">
                        <div class="message-meta">
                            <strong>{{ message.sender_role === 'client' ? dialogue.client_name : dialogue.manager_name }}</strong>
                            <span>{{ message.sender_role === 'client' ? 'Клиент' : 'Менеджер' }}</span>
                            <time :datetime="message.sent_at">{{ formatDate(message.sent_at) }}</time>
                        </div>
                        <p class="message-body mb-0">{{ message.body }}</p>
                    </li>
                </ol>
                <p v-else class="empty-state mb-0">В переписке пока нет сообщений.</p>
            </div>
        </section>
        <section class="col-xl-5" aria-labelledby="violations-heading">
            <div class="surface">
                <div class="panel-heading">
                    <h2 id="violations-heading">Нарушения</h2>
                    <span class="count-pill">{{ occurrences.length }}</span>
                </div>
                <p v-if="error" class="alert alert-danger m-3" role="alert">{{ error }}</p>
                <p v-if="!occurrences.length" class="empty-state mb-0">Нет нарушений.</p>
                <div v-else class="occurrences">
                    <article v-for="item in ordered" :key="item.id" class="occurrence">
                        <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                            <SeverityBadge :value="item.severity" />
                            <time class="small text-secondary" :datetime="item.occurred_at">{{ formatDate(item.occurred_at) }} UTC</time>
                        </div>
                        <h3>{{ item.rule_name }}</h3>
                        <p class="mb-2">{{ explanation(item) }}</p>
                        <p class="small text-secondary mb-2">{{ item.rule_description }}</p>
                        <p v-if="item.evidence.evaluated_until && !item.evidence.response_message_id" class="small text-secondary mb-2">
                            Оценка до {{ formatDate(item.evidence.evaluated_until) }} UTC
                        </p>
                        <div class="evidence-links">
                            <a v-for="link in evidenceLinks(item)" :key="link.id" :href="'#message-' + link.id">{{ link.label }}</a>
                        </div>
                        <div class="occurrence-actions">
                            <select class="form-select form-select-sm" :value="item.severity" :disabled="pending !== null"
                                :aria-label="'Критичность нарушения «' + item.rule_name + '»'"
                                @change="moderate(item, Number($event.target.value), $event.target)">
                                <option v-for="level in severities" :key="level.value" :value="level.value">{{ level.label }}</option>
                            </select>
                            <button type="button" class="btn btn-sm btn-outline-danger" :disabled="pending !== null" @click="moderate(item, null)">Удалить</button>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </div>
</template>
