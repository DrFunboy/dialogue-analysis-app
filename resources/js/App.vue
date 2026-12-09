<script setup>
import { csrf } from './api.js';
import Dialogues from './Dialogues.vue';
import DialogueDetail from './DialogueDetail.vue';
import Rules from './Rules.vue';

defineProps({ page: { type: Object, required: true } });
</script>

<template>
    <main v-if="page.view === 'login'" class="login-layout">
        <section class="login-card">
            <div class="brand mb-4"><span class="brand-mark" aria-hidden="true"></span>Диалог</div>
            <h1 class="page-title mb-2">Вход в систему</h1>
            <p class="text-secondary mb-4">Войдите, чтобы просматривать и проверять переписки.</p>
            <div v-if="page.authError" class="alert alert-danger py-2" role="alert">{{ page.authError }}</div>
            <form action="/login" method="post">
                <input type="hidden" name="_token" :value="csrf">
                <label for="email" class="form-label">Почта</label>
                <input id="email" class="form-control mb-3" type="email" name="email" autocomplete="username" :value="page.email" required autofocus>
                <label for="password" class="form-label">Пароль</label>
                <input id="password" class="form-control mb-4" type="password" name="password" autocomplete="current-password" required>
                <button class="btn btn-primary w-100" type="submit">Войти</button>
            </form>
        </section>
    </main>
    <div v-else class="workspace">
        <aside class="nav-rail">
            <a class="brand" href="/dialogues"><span class="brand-mark" aria-hidden="true"></span>Диалог</a>
            <nav class="rail-links" aria-label="Основная навигация">
                <a class="rail-link" :class="{ active: page.view !== 'rules' }" href="/dialogues"
                    :aria-current="page.view !== 'rules' ? 'page' : undefined">
                    <span class="nav-icon icon-messages" aria-hidden="true"></span> Диалоги
                </a>
                <a class="rail-link" :class="{ active: page.view === 'rules' }" href="/rules"
                    :aria-current="page.view === 'rules' ? 'page' : undefined">
                    <span class="nav-icon icon-rules" aria-hidden="true"></span> Правила
                </a>
            </nav>
            <form action="/logout" method="post" class="rail-footer">
                <input type="hidden" name="_token" :value="csrf">
                <button type="submit" class="btn btn-sm rail-exit">Выйти</button>
            </form>
        </aside>
        <main class="workspace-main">
            <Dialogues v-if="page.view === 'dialogues'" :dialogues="page.dialogues" />
            <DialogueDetail v-else-if="page.view === 'dialogue'" :page="page" />
            <Rules v-else :page="page" />
        </main>
    </div>
</template>
