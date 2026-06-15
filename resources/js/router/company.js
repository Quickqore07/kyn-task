export default [
    {
        path: '/companies',
        name: 'companies',
        component: () => import('../pages/companies/index.vue'),
        meta: { title: 'Companies', resource: 'companies', parent: 'companies' },
    },
    {
        path: '/companies/create',
        name: 'companies.create',
        component: () => import('../pages/companies/form.vue'),
        meta: { title: 'Create Company', resource: 'companies', mode: 'create', parent: 'companies' },
    },
    {
        path: '/companies/:id',
        name: 'companies.show',
        component: () => import('../pages/companies/show.vue'),
        meta: { title: 'Company Details', resource: 'companies', parent: 'companies' },
    },
    {
        path: '/companies/:id/edit',
        name: 'companies.edit',
        component: () => import('../pages/companies/form.vue'),
        meta: { title: 'Edit Company', resource: 'companies', mode: 'edit', parent: 'companies' },
    },
]
