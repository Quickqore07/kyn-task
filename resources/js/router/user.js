export default [
    {
        path: '/users',
        name: 'users',
        component: () => import('../pages/users/index.vue'),
        meta: { title: 'Users', resource: 'users', parent: 'users' },
    },
    {
        path: '/users/create',
        name: 'users.create',
        component: () => import('../pages/users/form.vue'),
        meta: { title: 'Create User', resource: 'users', mode: 'create', parent: 'users' },
    },
    {
        path: '/users/:id',
        name: 'users.show',
        component: () => import('../pages/users/show.vue'),
        meta: { title: 'User Details', resource: 'users', parent: 'users' },
    },
    {
        path: '/users/:id/edit',
        name: 'users.edit',
        component: () => import('../pages/users/form.vue'),
        meta: { title: 'Edit User', resource: 'users', mode: 'edit', parent: 'users' },
    },
]