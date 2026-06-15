<template>
    <div class="users-index">
        <Filterable
            ref="filterableRef"
            title="Users"
            url="users"
            :sortable="sortableColumns"
            :filter-groups="filterGroups"
            :show-search="true"
            @update:collection="handleCollectionUpdate"
        >
            <template #extra>
                <Button
                    v-if="can('user', 'create')"
                    icon-left="plus"
                    icon-size="sm"
                    variant="primary"
                    size="sm"
                    to="/users/create"
                >
                    New User
                </Button>
            </template>

            <template #heading>
                <tr>
                    <Th>No</Th>
                    <Th>Name</Th>
                    <Th>Username</Th>
                    <Th>Email</Th>
                    <Th>Role</Th>
                    <Th>Password</Th>
                    <Th>Created At</Th>
                    <Th align="right">Actions</Th>
                </tr>
            </template>

            <template #default="{ item, index }">
                <tr class="transition-colors hover:bg-primary-50/40">
                    <Td color="default">{{ index + 1 }}</Td>
                    <Td weight="medium" color="primary">{{ item.name }}</Td>
                    <Td color="secondary">{{ item.username }}</Td>
                    <Td color="secondary">{{ item.email }}</Td>
                    <Td color="secondary">
                        <span
                            v-if="item.role"
                            class="rounded-full bg-primary-50 px-2 py-1 text-xs font-medium text-primary-700"
                        >
                            {{ item.role.name || '-' }}
                        </span>
                        <span v-else class="text-gray-400">-</span>
                    </Td>
                    <Td color="secondary">{{ item.view_password || '-' }}</Td>
                    <Td color="secondary">{{ formatDate(item.created_at) }}</Td>
                    <Td align="right" weight="medium">
                        <div class="flex items-center justify-end gap-2">
                            <Button
                                v-if="can('user', 'show')"
                                :to="`/users/${item.id}`"
                                icon-left="eye"
                                icon-size="sm"
                                variant="outline-secondary"
                                size="xs"
                                title="View"
                            >
                            </Button>
                            <Button
                                v-if="can('user', 'update')"
                                :to="`/users/${item.id}/edit`"
                                icon-left="edit"
                                icon-size="sm"
                                variant="outline-primary"
                                size="xs"
                                title="Edit"
                            >
                            </Button>
                            <Button
                                v-if="can('user', 'delete') && item.deletable"
                                icon-left="trash"
                                icon-size="sm"
                                variant="danger"
                                size="xs"
                                title="Delete"
                                @click="handleDelete(item.id)"
                            >
                            </Button>
                        </div>
                    </Td>
                </tr>
            </template>
        </Filterable>
    </div>
</template>

<script setup>
import { useRoute } from 'vue-router'
import Filterable from '@/components/filterable.vue'
import { useIndexable } from '@/composables/useIndexable'
import { usePermission } from '@/composables/usePermission'
import Button from '@/components/ui/button.vue'
import SvgIcon from '@/components/SvgIcon.vue'
import Td from '@/components/ui/td.vue'
import Th from '@/components/ui/th.vue'
import { formatDate } from '@/utils/date'

const { can } = usePermission()
const route = useRoute()
const resource = route.meta?.resource || 'users'
const { filterableRef, setData, removeDB } = useIndexable(resource, 'user')

const sortableColumns = [
    { value: 'created_at', label: 'Created At' },
    { value: 'name', label: 'Name' },
    { value: 'username', label: 'Username' },
    { value: 'email', label: 'Email' },
]

const filterGroups = [
    {
        title: 'Basic Information',
        filters: [
            {
                name: 'name',
                title: 'Name',
                type: 'string',
                placeholder: 'Enter name',
            },
            {
                name: 'username',
                title: 'Username',
                type: 'string',
                placeholder: 'Enter username',
            },
            {
                name: 'email',
                title: 'Email',
                type: 'string',
                placeholder: 'Enter email',
            },
            {
                name: 'role_id',
                title: 'Role',
                type: 'lookup_only',
                placeholder: 'Enter role name',
                resource: 'roles',
                column: 'name',
            },
        ],
    },
    {
        title: 'Dates',
        filters: [
            {
                name: 'created_at',
                title: 'Created At',
                type: 'datetime',
                placeholder: 'Select date',
            },
            {
                name: 'updated_at',
                title: 'Updated At',
                type: 'datetime',
                placeholder: 'Select date',
            },
        ],
    },
]

const handleCollectionUpdate = () => {}

const handleDelete = async (id) => {
    const deleted = await removeDB(resource, id)

    if (deleted && filterableRef.value) {
        filterableRef.value.fetch()
    }
}

defineExpose({
    setData,
})
</script>
