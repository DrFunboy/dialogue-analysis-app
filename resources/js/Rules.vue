<script setup>
import { computed, nextTick, ref } from 'vue';
import { send } from './api.js';
import { severities } from './format.js';
import SeverityBadge from './SeverityBadge.vue';

const props = defineProps({ page: { type: Object, required: true } });
const rules = ref([...props.page.rules]);
const typeMap = Object.fromEntries(props.page.types.map(type => [type.value, type]));
const dialog = ref(null);
const editor = ref(null);
const error = ref('');
const editorError = ref('');
const saving = ref(false);
const switching = ref(null);
const fields = computed(() => typeMap[editor.value?.type]?.fields ?? {});

function criteriaFor(type, values = {}) {
    return Object.fromEntries(Object.entries(typeMap[type].fields).map(([key, field]) => [
        key, field.kind === 'phrases' ? (values[key] ?? []).join('\n') : (values[key] ?? field.default),
    ]));
}

async function edit(rule = null) {
    const type = rule?.type ?? props.page.types[0].value;
    editorError.value = '';
    editor.value = {
        id: rule?.id,
        type,
        name: rule?.name ?? '',
        description: rule?.description ?? '',
        severity: rule?.severity ?? 2,
        criteria: criteriaFor(type, rule?.criteria),
    };
    await nextTick();
    dialog.value.showModal();
}

function replaceRule(updated) {
    const index = rules.value.findIndex(rule => rule.id === updated.id);
    if (index === -1) rules.value.push(updated);
    else rules.value[index] = updated;
}

async function save() {
    editorError.value = '';
    saving.value = true;
    const { id, type, name, description, severity, criteria } = editor.value;
    const parameters = Object.fromEntries(Object.entries(fields.value).map(([key, field]) => [
        key, field.kind === 'phrases' ? criteria[key].split(/\r?\n/).map(line => line.trim()).filter(Boolean) : criteria[key],
    ]));

    try {
        replaceRule(await send(id ? '/rules/' + id : '/rules', id ? 'PATCH' : 'POST',
            { type, name, description, severity, criteria: parameters }));
        dialog.value.close();
    } catch (problem) {
        editorError.value = problem.message;
    } finally {
        saving.value = false;
    }
}

async function toggle(rule, input) {
    error.value = '';
    switching.value = rule.id;
    try {
        replaceRule(await send('/rules/' + rule.id + '/enabled', 'PATCH', { enabled: input.checked }));
    } catch (problem) {
        error.value = problem.message;
        input.checked = rule.enabled;
    } finally {
        switching.value = null;
    }
}

function shortCriteria(value, kind) {
    if (kind === 'phrases') return value.map(word => '«' + word + '»').join(', ');
    return String(value);
}
</script>

<template>
    <header class="page-heading detail-heading">
        <div>
            <h1 class="page-title">Правила анализа</h1>
            <p class="page-subtitle">Настраивайте критерии и критичность будущих срабатываний.</p>
        </div>
        <button type="button" class="btn btn-primary" @click="edit()">Добавить правило</button>
    </header>

    <p v-if="error" class="alert alert-danger" role="alert">{{ error }}</p>
    <section v-if="rules.length" class="rule-list" aria-label="Каталог правил">
        <article class="surface rule-card" v-for="rule in rules" :key="rule.id">
            <div class="rule-main">
                <p class="rule-type mb-1">{{ typeMap[rule.type].label }}</p>
                <h2 class="h5 mb-2">{{ rule.name }}</h2>
                <p class="text-secondary mb-3">{{ rule.description }}</p>
                <dl class="rule-criteria mb-0">
                    <div v-for="(field, key) in typeMap[rule.type].fields" :key="key">
                        <dt>{{ field.label.replace(', по одной на строку', '') }}</dt>
                        <dd>{{ shortCriteria(rule.criteria[key], field.kind) }}</dd>
                    </div>
                </dl>
            </div>
            <div class="rule-controls">
                <SeverityBadge :value="rule.severity" />
                <div class="form-check form-switch">
                    <input :id="'enabled-' + rule.id" type="checkbox" class="form-check-input" role="switch" :checked="rule.enabled"
                        :aria-label="'Активность правила «' + rule.name + '»'"
                        :disabled="switching !== null" @change="toggle(rule, $event.target)">
                    <label class="form-check-label" :for="'enabled-' + rule.id">{{ rule.enabled ? 'Включено' : 'Выключено' }}</label>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" @click="edit(rule)">Редактировать</button>
            </div>
        </article>
    </section>
    <p v-else class="surface empty-state">Правил пока нет.</p>

    <dialog ref="dialog" class="editor-dialog" aria-labelledby="editor-heading" @cancel="saving && $event.preventDefault()">
        <form v-if="editor" @submit.prevent="save">
            <div class="editor-header">
                <h2 id="editor-heading" class="h5 mb-0">{{ editor.id ? 'Редактировать правило' : 'Добавить правило' }}</h2>
                <button type="button" class="btn-close" aria-label="Закрыть" :disabled="saving" @click="dialog.close()"></button>
            </div>
            <div class="editor-body">
                <p v-if="editorError" class="alert alert-danger" role="alert">{{ editorError }}</p>
                <label for="rule-type" class="form-label">Тип правила</label>
                <select id="rule-type" v-model="editor.type" class="form-select mb-3" :disabled="Boolean(editor.id)"
                    @change="editor.criteria = criteriaFor(editor.type)">
                    <option v-for="type in page.types" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
                <label for="rule-name" class="form-label">Название</label>
                <input id="rule-name" v-model="editor.name" class="form-control mb-3" maxlength="120" required autofocus>
                <label for="rule-description" class="form-label">Описание</label>
                <textarea id="rule-description" v-model="editor.description" class="form-control mb-3" rows="2" maxlength="2000" required></textarea>
                <label for="rule-severity" class="form-label">Критичность</label>
                <select id="rule-severity" v-model.number="editor.severity" class="form-select mb-3">
                    <option v-for="level in severities" :key="level.value" :value="level.value">{{ level.label }}</option>
                </select>
                <div v-for="(field, key) in fields" :key="key" class="mb-3">
                    <label :for="'criteria-' + key" class="form-label">{{ field.label }}</label>
                    <textarea v-if="field.kind === 'phrases'" :id="'criteria-' + key" v-model="editor.criteria[key]" class="form-control" rows="3" required></textarea>
                    <input v-else :id="'criteria-' + key" v-model.number="editor.criteria[key]" class="form-control"
                        type="number" :min="field.min" :max="field.max" step="1" required>
                </div>
            </div>
            <div class="editor-footer">
                <button type="button" class="btn btn-outline-secondary" :disabled="saving" @click="dialog.close()">Отмена</button>
                <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Сохранение…' : 'Сохранить' }}</button>
            </div>
        </form>
    </dialog>
</template>
