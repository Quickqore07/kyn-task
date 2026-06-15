<template>
    <div class="social-media-index">
        <Filterable
            ref="filterableRef"
            title="Social Media"
            url="social-media"
            :sortable="sortableColumns"
            :filter-groups="filterGroups"
            :show-search="true"
            @update:collection="handleCollectionUpdate"
        >
            <template #extra>
                <Button
                    v-if="can('social_media', 'create')"
                    icon-left="plus"
                    icon-size="sm"
                    variant="primary"
                    size="sm"
                    to="/social-media/create"
                >
                    New Social Media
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
                                v-if="can('social_media', 'show')"
                                icon-left="eye"
                                icon-size="sm"
                                variant="outline-secondary"
                                size="xs"
                                :to="`/social-media/${item.id}`"
                                title="View"
                            />
                            <Button
                                v-if="can('social_media', 'update')"
                                :to="`/social-media/${item.id}/edit`"
                                icon-left="edit"
                                icon-size="sm"
                                variant="outline-primary"
                                size="xs"
                                title="Edit"
                            />
                            <Button
                                v-if="can('social_media', 'delete') && item.deletable"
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
const resource = route.meta?.resource || 'social-media'
const { filterableRef, setData, removeDB } = useIndexable(resource, 'social_media')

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
