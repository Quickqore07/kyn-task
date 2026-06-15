import { createRouter, createWebHistory } from 'vue-router';
import AppLayout from '../layouts/AppLayout.vue';
import DashboardPage from '../pages/DashboardPage.vue';
import user from './user';
import role from './role';
import task from './task';
import company from './company';
import socialMedia from './social-media';
import taskType from './task-type';

const routes = [
    {
        path: '/',
        component: AppLayout,
        redirect: '/users',
        children: [
            {
                path: 'dashboard',
                name: 'dashboard',
                component: DashboardPage,
                meta: { title: 'Dashboard' },
            },
           ...user,
           ...role,
           ...task,
           ...company,
           ...socialMedia,
           ...taskType,
        ],
    },
];

export default createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior() {
        return { top: 0 };
    },
});
