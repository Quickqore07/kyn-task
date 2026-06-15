<template>
    <div class="companies-index">
        <Filterable
            ref="filterableRef"
            title="Companies"
            url="companies"
            :sortable="sortableColumns"
            :filter-groups="filterGroups"
            :show-search="true"
            @update:collection="handleCollectionUpdate"
        >
            <template #extra>
                <Button
                    v-if="can('company', 'create')"
                    icon-left="plus"
                    icon-size="sm"
                    variant="primary"
                    size="sm"
                    to="/companies/create"
                >
                    New Company
                </Button>
            </template>

            <template #heading>
                <tr>
                    <Th>No</Th>
                    <Th>Name</Th>
                    <Th>Created By</Th>
                    <Th>Active</Th>
                    <Th>Created At</Th>
                    <Th align="right">Actions</Th>
                </tr>
            </template>

            <template #default="{ item, index }">
                <tr class="transition-colors hover:bg-primary-50/40">
                    <Td color="default">{{ index + 1 }}</Td>
                    <Td weight="medium" color="primary">{{ item.name }}</Td>
                    <Td color="secondary">{{ item.creator?.name || '-' }}</Td>
                    <Td color="secondary">
                        <span
                            class="rounded-full px-2 py-1 text-xs font-medium"
                            :class="item.active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'"
                        >
                            {{ item.active ? 'Active' : 'Inactive' }}
                        </span>
                    </Td>
                    <Td color="secondary">{{ formatDate(item.created_at) }}</Td>
                    <Td align="right" weight="medium">
                        <div class="flex items-center justify-end gap-2">
                            <Button
                                v-if="can('company', 'show')"
                                icon-left="eye"
                                icon-size="sm"
                                variant="outline-secondary"
                                size="xs"
                                :to="`/companies/${item.id}`"
                                title="View"
                            />
                            <Button
                                v-if="can('company', 'update')"
                                :to="`/companies/${item.id}/edit`"
                                icon-left="edit"
                                icon-size="sm"
                                variant="outline-primary"
                                size="xs"
                                title="Edit"
                            />
                            <Button
                                v-if="can('company', 'delete') && item.deletable"
                                icon-left="trash"
                                icon-size="sm"
                                variant="outline-danger"
                                size="xs"
                                title="Delete"
                                @click="handleDelete(item.id)"
                            />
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
import Td from '@/components/ui/td.vue'
import Th from '@/components/ui/th.vue'
import { formatDate } from '@/utils/date'

const { can } = usePermission()
const route = useRoute()
const resource = route.meta?.resource || 'companies'
const { filterableRef, setData, removeDB } = useIndexable(resource, 'company')

const sortableColumns = [
    { value: 'created_at', label: 'Created At' },
    { value: 'name', label: 'Name' },
    { value: 'active', label: 'Active' },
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
                name: 'active',
                title: 'Active',
                type: 'toggle',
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
