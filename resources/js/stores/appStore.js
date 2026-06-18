import axios from 'axios';
import { defineStore } from 'pinia';

export const useAppStore = defineStore('app', {
    state: () => ({
        booting: true,
        user: null,
        organization: null,
        reviews: [],
        pagination: null,
        loading: {
            login: false,
            organization: false,
            reviews: false,
            refresh: false,
        },
        errors: {
            login: null,
            organization: null,
            reviews: null,
        },
    }),

    actions: {
        async loadUser() {
            try {
                const { data } = await axios.get('/api/user');
                this.user = data;
                await this.loadOrganization();
            } catch {
                this.user = null;
            } finally {
                this.booting = false;
            }
        },

        async login(credentials) {
            this.loading.login = true;
            this.errors.login = null;

            try {
                await axios.get('/sanctum/csrf-cookie');
                const { data } = await axios.post('/login', credentials);
                this.user = data.user;
                await this.loadOrganization();
            } catch (error) {
                this.errors.login = error.response?.data?.message || 'Не удалось войти.';
            } finally {
                this.loading.login = false;
            }
        },

        async logout() {
            await axios.post('/logout');
            this.user = null;
            this.organization = null;
            this.reviews = [];
            this.pagination = null;
        },

        async loadOrganization() {
            this.loading.organization = true;
            this.errors.organization = null;

            try {
                const { data } = await axios.get('/api/organization');
                this.organization = data.organization;

                if (this.organization?.parse_status === 'success') {
                    await this.loadReviews(1);
                }
            } catch (error) {
                this.errors.organization = error.response?.data?.message || 'Не удалось загрузить организацию.';
            } finally {
                this.loading.organization = false;
            }
        },

        async saveOrganization(yandexUrl) {
            this.loading.organization = true;
            this.errors.organization = null;

            try {
                const { data } = await axios.post('/api/organization', { yandex_url: yandexUrl });
                this.organization = data.organization;
                this.reviews = [];
                this.pagination = null;

                if (this.organization?.parse_status === 'success') {
                    await this.loadReviews(1);
                }
            } catch (error) {
                this.errors.organization = error.response?.data?.message
                    || Object.values(error.response?.data?.errors || {})?.[0]?.[0]
                    || 'Не удалось сохранить ссылку.';
            } finally {
                this.loading.organization = false;
            }
        },

        async refreshOrganization() {
            this.loading.refresh = true;
            this.errors.organization = null;

            try {
                const { data } = await axios.post('/api/organization/refresh');
                this.organization = data.organization;

                if (this.organization?.parse_status === 'success') {
                    await this.loadReviews(1);
                }
            } catch (error) {
                this.errors.organization = error.response?.data?.message || 'Не удалось запустить обновление.';
            } finally {
                this.loading.refresh = false;
            }
        },

        async loadReviews(page = 1) {
            this.loading.reviews = true;
            this.errors.reviews = null;

            try {
                const { data } = await axios.get('/api/reviews', {
                    params: { page, per_page: 50 },
                });

                this.reviews = data.data;
                this.pagination = {
                    currentPage: data.current_page,
                    lastPage: data.last_page,
                    perPage: data.per_page,
                    total: data.total,
                };
            } catch (error) {
                this.errors.reviews = error.response?.data?.message || 'Не удалось загрузить отзывы.';
            } finally {
                this.loading.reviews = false;
            }
        },
    },
});
