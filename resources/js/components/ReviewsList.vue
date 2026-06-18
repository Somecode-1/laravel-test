<script setup>
import Pagination from './Pagination.vue';
import { useAppStore } from '../stores/appStore';

const store = useAppStore();
</script>

<template>
    <section class="panel reviews-panel">
        <div class="section-title">
            <h2>Отзывы</h2>
            <span v-if="store.pagination">{{ store.pagination.total }} всего</span>
        </div>

        <p v-if="store.loading.reviews" class="center-state">Загружаем отзывы...</p>
        <p v-else-if="store.errors.reviews" class="alert error">{{ store.errors.reviews }}</p>
        <p v-else-if="store.reviews.length === 0" class="empty-state">Отзывы не найдены.</p>

        <div v-else class="reviews-list">
            <article v-for="review in store.reviews" :key="review.id" class="review-item">
                <header>
                    <strong>{{ review.author || 'Анонимный пользователь' }}</strong>
                    <span>{{ review.date || 'Дата не указана' }}</span>
                </header>
                <p>{{ review.text || 'Без текста' }}</p>
                <div class="rating">Оценка: {{ review.rating || '-' }}</div>
            </article>
        </div>

        <Pagination
            v-if="store.pagination && store.pagination.lastPage > 1"
            :pagination="store.pagination"
            @change="store.loadReviews"
        />
    </section>
</template>
