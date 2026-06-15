<script setup>
import { onMounted, provide } from 'vue';
import { useAuthStore } from '@/stores/auth';
import AuthLoader from '@/components/layout/AuthLoader.vue';

const flow = window.FLOW ?? {};
const authStore = useAuthStore();

provide('appName', flow.appName ?? 'Laravel');
provide('logoutUrl', flow.logoutUrl ?? '/logout');
provide('permissionSchema', flow.permissionSchema ?? []);

onMounted(async () => {
    await authStore.fetchUser();
});
</script>

<template>
    <AuthLoader />
    <router-view v-if="!authStore.loading" />
</template>
