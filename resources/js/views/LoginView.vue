<script setup>
import { reactive } from 'vue';
import { useAppStore } from '../stores/appStore';

const store = useAppStore();
const form = reactive({
    email: 'test@example.com',
    password: 'password',
});
</script>

<template>
    <section class="auth-layout">
        <form class="auth-card" @submit.prevent="store.login(form)">
            <div>
                <p class="eyebrow">Yandex Maps Parser</p>
                <h1>Вход</h1>
            </div>

            <label>
                Email
                <input v-model="form.email" type="email" autocomplete="email" required>
            </label>

            <label>
                Пароль
                <input v-model="form.password" type="password" autocomplete="current-password" required>
            </label>

            <p v-if="store.errors.login" class="alert error">{{ store.errors.login }}</p>

            <button type="submit" :disabled="store.loading.login">
                {{ store.loading.login ? 'Входим...' : 'Войти' }}
            </button>
        </form>
    </section>
</template>
