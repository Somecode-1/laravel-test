<script setup>
import { computed, ref, watch } from 'vue';
import { useAppStore } from '../stores/appStore';

const store = useAppStore();
const yandexUrl = ref('');

watch(
    () => store.organization?.yandex_url,
    (url) => {
        yandexUrl.value = url || '';
    },
    { immediate: true },
);

const disabled = computed(() => store.loading.organization || store.loading.refresh);
</script>

<template>
    <form class="panel organization-form" @submit.prevent="store.saveOrganization(yandexUrl)">
        <label>
            Ссылка на карточку организации
            <input
                v-model="yandexUrl"
                type="url"
                placeholder="https://yandex.ru/maps/org/..."
                required
            >
        </label>

        <div class="form-actions">
            <button type="submit" :disabled="disabled">
                {{ store.loading.organization ? 'Сохраняем...' : 'Сохранить и спарсить' }}
            </button>
            <button
                class="secondary"
                type="button"
                :disabled="disabled || !store.organization"
                @click="store.refreshOrganization"
            >
                {{ store.loading.refresh ? 'Обновляем...' : 'Refresh' }}
            </button>
        </div>
    </form>
</template>
