<script setup>
import OrganizationForm from '../components/OrganizationForm.vue';
import OrganizationSummary from '../components/OrganizationSummary.vue';
import ReviewsList from '../components/ReviewsList.vue';
import { useAppStore } from '../stores/appStore';

const store = useAppStore();
</script>

<template>
    <section class="settings-layout">
        <header class="topbar">
            <div>
                <h1>Отзывы организации</h1>
            </div>

            <div class="topbar-actions">
                <span>{{ store.user?.email }}</span>
                <button class="secondary" type="button" @click="store.logout">Выйти</button>
            </div>
        </header>

        <OrganizationForm />

        <p v-if="store.errors.organization" class="alert error">{{ store.errors.organization }}</p>
        <p v-if="store.organization?.parse_status === 'failed'" class="alert error">
            {{ store.organization.parse_error || 'Парсинг завершился с ошибкой.' }}
        </p>

        <OrganizationSummary v-if="store.organization" />
        <ReviewsList v-if="store.organization?.parse_status === 'success'" />
    </section>
</template>
