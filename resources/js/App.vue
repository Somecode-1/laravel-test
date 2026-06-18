<script setup>
import { onMounted } from 'vue';
import { useAppStore } from './stores/appStore';
import LoginView from './views/LoginView.vue';
import SettingsView from './views/SettingsView.vue';

const store = useAppStore();

onMounted(() => {
    store.loadUser();
});
</script>

<template>
    <main class="app-shell">
        <div v-if="store.booting" class="center-state">Загрузка...</div>
        <LoginView v-else-if="!store.user" />
        <SettingsView v-else />
    </main>
</template>
