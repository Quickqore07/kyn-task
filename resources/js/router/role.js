export default [

    {

        path: '/roles',

        name: 'roles',

        component: () => import('../pages/roles/index.vue'),

        meta: { title: 'Roles', resource: 'roles', parent: 'roles' },

    },

    {

        path: '/roles/create',

        name: 'roles.create',

        component: () => import('../pages/roles/form.vue'),

        meta: { title: 'Create Role', resource: 'roles', mode: 'create', parent: 'roles' },

    },

    {

        path: '/roles/:id',

        name: 'roles.show',

        component: () => import('../pages/roles/show.vue'),

        meta: { title: 'Role Details', resource: 'roles', parent: 'roles' },

    },

    {

        path: '/roles/:id/edit',

        name: 'roles.edit',

        component: () => import('../pages/roles/form.vue'),

        meta: { title: 'Edit Role', resource: 'roles', mode: 'edit', parent: 'roles' },

    },

]

