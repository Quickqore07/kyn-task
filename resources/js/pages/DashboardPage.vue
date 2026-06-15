<script setup>
import { computed } from 'vue';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();
const user = computed(() => authStore.user ?? { name: '', username: '', email: '' });
</script>

<template>
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="text-lg font-semibold text-gray-900">You're signed in</h2>
        <p class="mt-2 text-sm leading-relaxed text-gray-600 sm:text-base">
            Welcome, {{ user.username }}. This page is routed with Vue Router.
        </p>

        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <p class="text-sm font-medium text-gray-900">Profile</p>
                <p class="mt-1 text-sm text-gray-600">{{ user.name }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <p class="text-sm font-medium text-gray-900">Username</p>
                <p class="mt-1 text-sm text-gray-600">{{ user.username }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 sm:col-span-2 lg:col-span-1">
                <p class="text-sm font-medium text-gray-900">Email</p>
                <p class="mt-1 break-all text-sm text-gray-600">{{ user.email }}</p>
            </div>
        </div>
    </div>
</template>
