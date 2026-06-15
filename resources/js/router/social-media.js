export default [
    {
        path: '/social-media',
        name: 'social-media',
        component: () => import('../pages/social-media/index.vue'),
        meta: { title: 'Social Media', resource: 'social-media', parent: 'social-media' },
    },
    {
        path: '/social-media/create',
        name: 'social-media.create',
        component: () => import('../pages/social-media/form.vue'),
        meta: { title: 'Create Social Media', resource: 'social-media', mode: 'create', parent: 'social-media' },
    },
    {
        path: '/social-media/:id',
        name: 'social-media.show',
        component: () => import('../pages/social-media/show.vue'),
        meta: { title: 'Social Media Details', resource: 'social-media', parent: 'social-media' },
    },
    {
        path: '/social-media/:id/edit',
        name: 'social-media.edit',
        component: () => import('../pages/social-media/form.vue'),
        meta: { title: 'Edit Social Media', resource: 'social-media', mode: 'edit', parent: 'social-media' },
    },
]
