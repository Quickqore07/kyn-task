export default [
    {
        path: '/tasks',
        name: 'tasks',
        component: () => import('../pages/tasks/index.vue'),
        meta: { title: 'Tasks', resource: 'tasks', parent: 'tasks' },
    },
    {
        path: '/tasks/create',
        name: 'tasks.create',
        component: () => import('../pages/tasks/form.vue'),
        meta: { title: 'Create Task', resource: 'tasks', mode: 'create', parent: 'tasks' },
    },
    {
        path: '/tasks/:id',
        name: 'tasks.show',
        component: () => import('../pages/tasks/show.vue'),
        meta: { title: 'Task Details', resource: 'tasks', parent: 'tasks' },
    },
    {
        path: '/tasks/:id/edit',
        name: 'tasks.edit',
        component: () => import('../pages/tasks/form.vue'),
        meta: { title: 'Edit Task', resource: 'tasks', mode: 'edit', parent: 'tasks' },
    },
]
