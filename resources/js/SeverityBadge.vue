<script setup>
import { severities } from './format.js';

defineProps({ value: Number });
</script>

<template>
    <span class="severity-pill" :class="'severity-' + (value || 'none')">
        <span class="severity-dot" aria-hidden="true"></span>
        {{ severities.find(level => level.value === value)?.label ?? 'Нет нарушений' }}
    </span>
</template>
