<script setup>
import { computed } from 'vue';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();
const user = computed(() => authStore.user ?? { name: '', username: '', email: '' });
</script>

<template>
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="text-lg font-semibold text-gray-900">Profile</h2>
        <p class="mt-2 text-sm leading-relaxed text-gray-600 sm:text-base">
            View and manage your account details.
        </p>

        <dl class="mt-6 divide-y divide-gray-200 rounded-xl border border-gray-200">
            <div class="flex flex-col gap-1 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <dt class="text-sm font-medium text-gray-500">Full name</dt>
                <dd class="text-sm text-gray-900">{{ user.name }}</dd>
            </div>
            <div class="flex flex-col gap-1 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <dt class="text-sm font-medium text-gray-500">Username</dt>
                <dd class="text-sm text-gray-900">{{ user.username }}</dd>
            </div>
            <div class="flex flex-col gap-1 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <dt class="text-sm font-medium text-gray-500">Email</dt>
                <dd class="break-all text-sm text-gray-900">{{ user.email }}</dd>
            </div>
        </dl>
    </div>
</template>
