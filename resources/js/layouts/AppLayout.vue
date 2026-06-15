<script setup>
import { computed, inject, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { usePermission } from '@/composables/usePermission';
import SvgIcon from '../components/SvgIcon.vue';

const authStore = useAuthStore();
const { can } = usePermission();
const appName = inject('appName');
const logoutUrl = inject('logoutUrl');
const route = useRoute();

const user = computed(() => authStore.user ?? { name: '', username: '' });

const sidebarCollapsed = ref(false);
const mobileSidebarOpen = ref(false);

onMounted(() => {
    const stored = localStorage.getItem('sidebar-collapsed');
    if (stored !== null) {
        sidebarCollapsed.value = stored === 'true';
    }
});

watch(sidebarCollapsed, (value) => {
    localStorage.setItem('sidebar-collapsed', String(value));
});

watch(() => route.path, () => {
    mobileSidebarOpen.value = false;
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

const pageTitle = computed(() => route.meta.title ?? 'Dashboard');

const navGroups = computed(() => {
    const menuLinks = [];

    if (can('user', 'index')) {
        menuLinks.push({ name: 'users', label: 'Users', to: { name: 'users' }, icon: 'user' });
    }

    if (can('role', 'index')) {
        menuLinks.push({ name: 'roles', label: 'Roles', to: { name: 'roles' }, icon: 'lock' });
    }

    if (can('task', 'index')) {
        menuLinks.push({ name: 'tasks', label: 'Tasks', to: { name: 'tasks' }, icon: 'clipboard' });
    }

    const settingsLinks = [];

    if (can('company', 'index')) {
        settingsLinks.push({ name: 'companies', label: 'Company', to: { name: 'companies' }, icon: 'building' });
    }

    if (can('social_media', 'index')) {
        settingsLinks.push({ name: 'social-media', label: 'Social Media', to: { name: 'social-media' }, icon: 'share' });
    }

    if (can('task_type', 'index')) {
        settingsLinks.push({ name: 'task-types', label: 'Task Types', to: { name: 'task-types' }, icon: 'clipboard' });
    }

    const groups = [{ label: 'Menu', links: menuLinks }];

    if (settingsLinks.length) {
        groups.push({ label: 'Settings', links: settingsLinks });
    }

    return groups;
});

const isLinkActive = (link) => route.name === link.name || route.meta.parent === link.name;

const toggleSidebar = () => {
    sidebarCollapsed.value = !sidebarCollapsed.value;
};

const toggleMobileSidebar = () => {
    mobileSidebarOpen.value = !mobileSidebarOpen.value;
};
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <div
            v-if="mobileSidebarOpen"
            class="fixed inset-0 z-30 bg-black/40 lg:hidden"
            @click="mobileSidebarOpen = false"
        />

        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 flex-col border-r border-gray-800 bg-gray-900 text-gray-400 shadow-lg transition-[width,transform] duration-300 ease-in-out lg:shadow-none"
            :class="[
                mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                sidebarCollapsed ? 'lg:w-[4.5rem]' : 'lg:w-64',
            ]"
        >
            <div
                class="flex items-center border-b border-gray-800"
                :class="sidebarCollapsed ? 'justify-center px-2 py-4' : 'px-4 py-4'"
            >
                <div
                    class="flex min-w-0 items-center"
                    :class="sidebarCollapsed ? 'justify-center' : 'gap-3'"
                >
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded bg-[var(--color-brand)] text-sm font-bold !text-white">
                        K
                    </div>
                    <div v-show="!sidebarCollapsed" class="min-w-0">
                        <p class="truncate text-[10px] font-semibold uppercase tracking-widest text-gray-500">
                            {{ appName }}
                        </p>
                        <h4 class="truncate text-sm font-semibold !text-white">KYN Tasks</h4>
                    </div>
                </div>
            </div>

            <button
                type="button"
                class="absolute -right-3 top-[4.5rem] z-10 hidden h-6 w-6 items-center justify-center rounded-full border border-gray-700 bg-gray-900 text-gray-400 shadow transition hover:border-gray-600 hover:bg-gray-800 hover:text-white lg:flex"
                :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                @click="toggleSidebar"
            >
                <svg
                    class="h-3.5 w-3.5 transition-transform duration-300"
                    :class="sidebarCollapsed ? 'rotate-180' : ''"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <div class="flex-1 overflow-x-hidden overflow-y-auto py-3">
                <template v-for="group in navGroups" :key="group.label">
                    <p
                        v-show="!sidebarCollapsed"
                        class="mb-2 px-4 text-[10px] font-semibold uppercase tracking-widest text-gray-600"
                        :class="group.label === 'Settings' ? '!mt-4' : ''"
                    >
                        {{ group.label }}
                    </p>

                    <nav class="flex flex-col gap-0.5 px-2">
                        <router-link
                            v-for="link in group.links"
                            :key="link.name"
                            :to="link.to"
                            :title="sidebarCollapsed ? link.label : undefined"
                            class="flex items-center gap-3 rounded-lg py-2.5 text-sm transition-colors"
                            :class="[
                                sidebarCollapsed ? 'justify-center px-2' : 'px-3',
                                isLinkActive(link)
                                    ? 'bg-gray-800 font-medium !text-white'
                                    : 'text-gray-400 hover:bg-gray-800/60 hover:text-gray-200',
                            ]"
                        >
                            <SvgIcon :name="link.icon" size="sm" class="shrink-0" />
                            <span v-show="!sidebarCollapsed">{{ link.label }}</span>
                        </router-link>
                    </nav>
                </template>
            </div>

            <div
                class="border-t border-gray-800"
                :class="sidebarCollapsed ? 'px-2 py-3' : 'px-4 py-4'"
            >
                <div v-show="!sidebarCollapsed" class="mb-3">
                    <p class="truncate text-sm font-medium !text-white">{{ user.name }}</p>
                    <p class="truncate text-xs text-gray-500">{{ user.username }}</p>
                </div>

                <form method="POST" :action="logoutUrl">
                    <input type="hidden" name="_token" :value="csrfToken">
                    <button
                        type="submit"
                        :title="sidebarCollapsed ? 'Log out' : undefined"
                        class="flex w-full items-center justify-center border border-gray-700 bg-transparent text-sm text-gray-300 transition hover:border-gray-600 hover:bg-gray-800 hover:text-white"
                        :class="sidebarCollapsed ? 'p-2' : 'gap-2 px-3 py-2'"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span v-show="!sidebarCollapsed">Log out</span>
                    </button>
                </form>
            </div>
        </aside>

        <div
            class="flex min-h-screen min-w-0 flex-col transition-[margin-left] duration-300 ease-in-out"
            :class="sidebarCollapsed ? 'lg:ml-[4.5rem]' : 'lg:ml-64'"
        >
            <header class="border-b border-gray-200 bg-white px-4 py-4 shadow-sm sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="flex h-9 w-9 items-center justify-center rounded border border-gray-300 text-gray-600 transition hover:bg-gray-50 lg:hidden"
                        aria-label="Toggle navigation"
                        @click="toggleMobileSidebar"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <!-- <h2 class="text-xl font-semibold text-gray-800 sm:text-2xl !mb-0">{{ pageTitle }}</h2> -->
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <router-view />
            </main>
        </div>
    </div>
</template>
