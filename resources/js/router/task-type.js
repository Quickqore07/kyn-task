export default [
    {
        path: '/task-types',
        name: 'task-types',
        component: () => import('../pages/task-types/index.vue'),
        meta: { title: 'Task Types', resource: 'task-types', parent: 'task-types' },
    },
    {
        path: '/task-types/create',
        name: 'task-types.create',
        component: () => import('../pages/task-types/form.vue'),
        meta: { title: 'Create Task Type', resource: 'task-types', mode: 'create', parent: 'task-types' },
    },
    {
        path: '/task-types/:id',
        name: 'task-types.show',
        component: () => import('../pages/task-types/show.vue'),
        meta: { title: 'Task Type Details', resource: 'task-types', parent: 'task-types' },
    },
    {
        path: '/task-types/:id/edit',
        name: 'task-types.edit',
        component: () => import('../pages/task-types/form.vue'),
        meta: { title: 'Edit Task Type', resource: 'task-types', mode: 'edit', parent: 'task-types' },
    },
]
