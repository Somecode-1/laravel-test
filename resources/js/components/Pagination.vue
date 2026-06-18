<script setup>
defineProps({
    pagination: {
        type: Object,
        required: true,
    },
});

defineEmits(['change']);
</script>

<template>
    <nav class="pagination">
        <button
            class="secondary"
            type="button"
            :disabled="pagination.currentPage <= 1"
            @click="$emit('change', pagination.currentPage - 1)"
        >
            Назад
        </button>

        <span>Страница {{ pagination.currentPage }} из {{ pagination.lastPage }}</span>

        <button
            class="secondary"
            type="button"
            :disabled="pagination.currentPage >= pagination.lastPage"
            @click="$emit('change', pagination.currentPage + 1)"
        >
            Вперед
        </button>
    </nav>
</template>
