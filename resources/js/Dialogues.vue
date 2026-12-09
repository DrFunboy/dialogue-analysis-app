<script setup>
import { computed, ref } from 'vue';
import { formatDate, outcomes } from './format.js';
import SeverityBadge from './SeverityBadge.vue';

const props = defineProps({ dialogues: { type: Array, required: true } });
const search = ref('');
const flaggedOnly = ref(false);
const flagged = computed(() => props.dialogues.filter(item => item.occurrences_count > 0).length);
const visible = computed(() => {
    const query = search.value.toLocaleLowerCase('ru').trim();
    return props.dialogues.filter(item => {
        if (flaggedOnly.value && !item.occurrences_count) return false;
        return [item.subject, item.client_name, item.manager_name].some(value => value.toLocaleLowerCase('ru').includes(query));
    });
});
</script>

<template>
    <header class="page-heading">
        <h1 class="page-title">Диалоги</h1>
        <p class="page-subtitle">Переписки менеджеров с клиентами и результаты анализа.</p>
    </header>

    <section class="surface" aria-label="Список диалогов">
        <div class="table-toolbar">
            <div class="filter-group" aria-label="Фильтр нарушений">
                <button type="button" class="filter-tab" :class="{ selected: !flaggedOnly }" :aria-pressed="!flaggedOnly" @click="flaggedOnly = false">
                    Все диалоги <span>{{ dialogues.length }}</span>
                </button>
                <button type="button" class="filter-tab" :class="{ selected: flaggedOnly }" :aria-pressed="flaggedOnly" @click="flaggedOnly = true">
                    С нарушениями <span>{{ flagged }}</span>
                </button>
            </div>
            <input v-model="search" class="form-control search-input" type="search" aria-label="Поиск по диалогам" placeholder="Поиск по диалогам">
        </div>
        <div v-if="visible.length" class="table-responsive">
            <table class="table dialogue-table mb-0 align-middle">
                <thead><tr>
                    <th scope="col">Диалог</th>
                    <th scope="col">Менеджер</th>
                    <th scope="col">Результат</th>
                    <th scope="col">Критичность</th>
                    <th scope="col">Последнее сообщение · UTC</th>
                </tr></thead>
                <tbody>
                    <tr v-for="item in visible" :key="item.id">
                        <td>
                            <a class="row-title" :href="'/dialogues/' + item.id">{{ item.subject }}</a>
                            <div class="row-secondary">{{ item.client_name }}</div>
                        </td>
                        <td>{{ item.manager_name }}</td>
                        <td><span class="result-pill" :class="'result-' + (item.result ?? 'open')">{{ outcomes[item.result] ?? 'Открыт' }}</span></td>
                        <td><SeverityBadge :value="item.severity" /></td>
                        <td class="text-secondary text-nowrap">{{ formatDate(item.messages_max_sent_at) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else class="empty-state mb-0" role="status">{{ dialogues.length ? 'По заданным условиям диалоги не найдены.' : 'Диалогов пока нет.' }}</p>
    </section>
</template>
