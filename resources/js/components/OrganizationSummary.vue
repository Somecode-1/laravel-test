<script setup>
import { computed } from 'vue';
import { useAppStore } from '../stores/appStore';

const store = useAppStore();

const statusLabel = computed(() => ({
    pending: 'В очереди',
    processing: 'Парсинг',
    success: 'Готово',
    failed: 'Ошибка',
}[store.organization?.parse_status] || 'Нет данных'));
</script>

<template>
    <section class="panel summary">
        <div>
            <p class="muted">Организация</p>
            <h2>{{ store.organization.name || 'Название пока не получено' }}</h2>
            <p class="muted">Статус: {{ statusLabel }}</p>

            <dl class="organization-details">
                <template v-if="store.organization.category">
                    <dt>Категория</dt>
                    <dd>{{ store.organization.category }}</dd>
                </template>
                <template v-if="store.organization.address">
                    <dt>Адрес</dt>
                    <dd>{{ store.organization.address }}</dd>
                </template>
                <template v-if="store.organization.phone">
                    <dt>Телефон</dt>
                    <dd>{{ store.organization.phone }}</dd>
                </template>
                <template v-if="store.organization.working_hours">
                    <dt>Время работы</dt>
                    <dd>{{ store.organization.working_hours }}</dd>
                </template>
            </dl>
        </div>

        <div class="metrics">
            <div>
                <span>Рейтинг</span>
                <strong>{{ store.organization.rating || '-' }}</strong>
            </div>
            <div>
                <span>Оценок</span>
                <strong>{{ store.organization.ratings_count }}</strong>
            </div>
            <div>
                <span>Отзывов</span>
                <strong>{{ store.organization.reviews_count }}</strong>
            </div>
        </div>
    </section>
</template>
