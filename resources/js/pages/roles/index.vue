<template>
    <div class="roles-index">
        <Filterable
            ref="filterableRef"
            title="Roles"
            url="roles"
            :sortable="sortableColumns"
            :filter-groups="filterGroups"
            :show-search="true"
            @update:collection="handleCollectionUpdate"
        >
            <template #extra>
                <Button
                    v-if="can('role', 'create')"
                    icon-left="plus"
                    icon-size="sm"
                    variant="primary"
                    size="sm"
                    to="/roles/create"
                >
                    New Role
                </Button>
            </template>

            <template #heading>
                <tr>
                    <Th>No</Th>
                    <Th>Name</Th>
                    <Th>Users</Th>
                    <Th>Created At</Th>
                    <Th align="right">Actions</Th>
                </tr>
            </template>

            <template #default="{ item, index }">
                <tr class="transition-colors hover:bg-primary-50/40">
                    <Td color="default">{{ index + 1 }}</Td>
                    <Td weight="medium" color="primary">{{ item.name }}</Td>
                    <Td color="secondary">{{ item.users_count ?? 0 }}</Td>
                    <Td color="secondary">{{ formatDate(item.created_at) }}</Td>
                    <Td align="right" weight="medium" >
                        <div class="flex items-center justify-end gap-2" v-if="!rollIsAdmin(item)">
                            <Button
                                v-if="can('role', 'show')"
                                icon-left="eye"
                                icon-size="sm"
                                variant="outline-secondary"
                                size="xs"
                                :to="`/roles/${item.id}`"
                                title="View"
                            >
                            </Button>
                            <Button
                                v-if="can('role', 'update')"
                                :to="`/roles/${item.id}/edit`"
                                icon-left="edit"
                                icon-size="sm"
                                variant="outline-primary"
                                size="xs"
                                title="Edit"
                            >
                            </Button>
                            <Button
                                v-if="can('role', 'delete') && item.deletable"
                                icon-left="trash"
                                icon-size="sm"
                                variant="outline-danger"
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
import { computed } from 'vue'
const { can } = usePermission()
const route = useRoute()
const resource = route.meta?.resource || 'roles'
const { filterableRef, setData, removeDB } = useIndexable(resource, 'role')

const sortableColumns = [
    { value: 'created_at', label: 'Created At' },
    { value: 'name', label: 'Name' },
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

const rollIsAdmin = computed(() => {
    return (role) => {
        return role.name.toLowerCase() === 'admin' || role.name.toLowerCase() === 'super admin'
    }
})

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
