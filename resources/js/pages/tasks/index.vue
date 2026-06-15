<template>
    <div class="tasks-index">
        <Filterable
            ref="filterableRef"
            title="Tasks"
            url="tasks"
            :sortable="sortableColumns"
            :filter-groups="filterGroups"
            :show-search="true"
            @update:collection="handleCollectionUpdate"
        >
            <template #extra>
                <Button
                    v-if="can('task', 'index')"
                    type="button"
                    icon-left="download"
                    icon-size="sm"
                    variant="outline-secondary"
                    size="sm"
                    :disabled="exporting"
                    @click="exportTasks"
                >
                    Export Excel
                </Button>
                <Button
                    v-if="can('task', 'create')"
                    icon-left="plus"
                    icon-size="sm"
                    variant="primary"
                    size="sm"
                    to="/tasks/create"
                >
                    New Task
                </Button>
            </template>

            <template #heading>
                <tr>
                    <Th>No</Th>
                    <Th>Task #</Th>
                    <Th>Name</Th>
                    <Th>Priority</Th>
                    <Th>Status</Th>
                    <Th>Assigned To</Th>
                    <Th>Start Date</Th>
                    <Th>End Date</Th>
                    <Th>Expected End</Th>
                    <Th>Created At</Th>
                    <Th align="right">Actions</Th>
                </tr>
            </template>

            <template #default="{ item, index }">
                <tr class="transition-colors hover:bg-primary-50/40">
                    <Td color="default">{{ index + 1 }}</Td>
                    <Td color="default">{{ item.task_number }}</Td>
                    <Td weight="medium" color="primary">
                        <button
                            v-if="can('task', 'show')"
                            type="button"
                            class="text-left font-medium text-primary-600 transition-colors hover:text-primary-800 hover:underline"
                            @click="openTaskModal(item)"
                        >
                            {{ item.name }}
                        </button>
                        <span v-else>{{ item.name }}</span>
                    </Td>
                    <Td color="secondary">
                        <span
                            class="rounded-full px-2 py-1 text-xs font-medium capitalize"
                            :class="priorityClass(item.priority)"
                        >
                            {{ item.priority || '-' }}
                        </span>
                    </Td>
                    <Td color="secondary">
                        <span
                            class="rounded-full px-2 py-1 text-xs font-medium"
                            :class="statusClass(item.status)"
                        >
                            {{ formatStatus(item.status) }}
                        </span>
                    </Td>
                    <Td color="secondary">{{ item.assignee?.name || '-' }}</Td>
                    <Td color="secondary">{{ formatDate(item.start_date) }}</Td>
                    <Td color="secondary">{{ formatDate(item.end_date) }}</Td>
                    <Td color="secondary">{{ formatDate(item.expected_end_date) }}</Td>
                    <Td color="secondary">{{ formatDate(item.created_at) }}</Td>
                    <Td align="right" weight="medium">
                        <div class="flex items-center justify-end gap-2">
                            <Button
                                v-if="canComment"
                                type="button"
                                icon-left="plus"
                                icon-size="sm"
                                variant="outline-secondary"
                                size="xs"
                                title="Add comment"
                                >
                                <!-- @click="openCommentModal(item)" -->
                            </Button>
                            <Button
                                v-if="can('task', 'show')"
                                icon-left="eye"
                                icon-size="sm"
                                variant="outline-primary"
                                size="xs"
                                :to="`/tasks/${item.id}`"
                                title="Quick view"
                                >
                                <!-- @click="openTaskModal(item)" -->
                            </Button>
                            <Button
                                v-if="can('task', 'update')"
                                :to="`/tasks/${item.id}/edit`"
                                title="Edit"
                                icon-left="edit"
                                icon-size="sm"
                                variant="info"
                                size="xs"
                            >
                            </Button>
                        </div>
                    </Td>
                </tr>
            </template>
        </Filterable>

        <TaskDetailModal
            v-model:open="modalOpen"
            :task-id="selectedTaskId"
            :task-name="selectedTaskName"
            @updated="handleTaskUpdated"
        />

        <TaskCommentModal
            v-model:open="commentModalOpen"
            :task-id="commentTaskId"
            :task-name="commentTaskName"
        />
    </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import Filterable from '@/components/filterable.vue'
import TaskDetailModal from '@/components/tasks/task-detail-modal.vue'
import TaskCommentModal from '@/components/tasks/task-comment-modal.vue'
import { useIndexable } from '@/composables/useIndexable'
import { usePermission } from '@/composables/usePermission'
import { useMessage } from '@/composables/useMessage'
import api from '@/services/api'
import Button from '@/components/ui/button.vue'
import SvgIcon from '@/components/SvgIcon.vue'
import Td from '@/components/ui/td.vue'
import Th from '@/components/ui/th.vue'
import { formatDate } from '@/utils/date'
import { priorityClass, statusClass, formatStatus } from '@/composables/useTaskDetail'

const { can } = usePermission()
const message = useMessage()
const route = useRoute()
const resource = route.meta?.resource || 'tasks'
const { filterableRef, setData } = useIndexable(resource, 'task')

const exporting = ref(false)

const canComment = computed(() => can('task', 'comment') || can('task', 'update'))

const modalOpen = ref(false)
const selectedTaskId = ref(null)
const selectedTaskName = ref('')

const commentModalOpen = ref(false)
const commentTaskId = ref(null)
const commentTaskName = ref('')

const sortableColumns = [
    { value: 'created_at', label: 'Created At' },
    { value: 'name', label: 'Name' },
    { value: 'priority', label: 'Priority' },
    { value: 'status', label: 'Status' },
    { value: 'start_date', label: 'Start Date' },
    { value: 'end_date', label: 'End Date' },
    { value: 'expected_end_date', label: 'Expected End Date' },
]

const filterGroups = [
    {
        title: 'Basic Information',
        filters: [
            {
                name: 'name',
                title: 'Name',
                type: 'string',
                placeholder: 'Enter task name',
            },
            {
                name: 'description',
                title: 'Description',
                type: 'string',
                placeholder: 'Enter description',
            },
            {
                name: 'priority',
                title: 'Priority',
                type: 'string',
                placeholder: 'low, medium, high, critical',
            },
            {
                name: 'status',
                title: 'Status',
                type: 'string',
                placeholder: 'pending, in_progress, completed, on_hold, cancelled',
            },
            {
                name: 'assign_to',
                title: 'Assigned To',
                type: 'lookup_only',
                placeholder: 'Enter user name',
                resource: 'users',
                column: 'name',
            },
        ],
    },
    {
        title: 'Dates',
        filters: [
            {
                name: 'start_date',
                title: 'Start Date',
                type: 'date',
                placeholder: 'Select date',
            },
            {
                name: 'end_date',
                title: 'End Date',
                type: 'date',
                placeholder: 'Select date',
            },
            {
                name: 'expected_end_date',
                title: 'Expected End Date',
                type: 'date',
                placeholder: 'Select date',
            },
            {
                name: 'created_at',
                title: 'Created At',
                type: 'datetime',
                placeholder: 'Select date',
            },
        ],
    },
]

const openTaskModal = (item) => {
    selectedTaskId.value = item.id
    selectedTaskName.value = item.name
    modalOpen.value = true
}

const openCommentModal = (item) => {
    commentTaskId.value = item.id
    commentTaskName.value = item.name
    commentModalOpen.value = true
}

const handleTaskUpdated = () => {
    filterableRef.value?.fetch()
}

const handleCollectionUpdate = () => {}

const exportTasks = async () => {
    const params = filterableRef.value?.getCurrentParams()

    if (!params) {
        return
    }

    exporting.value = true

    try {
        const response = await api.get('tasks/export', {
            params,
            responseType: 'blob',
        })

        const filename = response.headers['content-disposition']?.match(/filename="?([^"]+)"?/)?.[1]
            || `tasks-${new Date().toISOString().slice(0, 10)}.xlsx`

        const url = window.URL.createObjectURL(new Blob([response.data]))
        const link = document.createElement('a')
        link.href = url
        link.setAttribute('download', filename)
        document.body.appendChild(link)
        link.click()
        link.remove()
        window.URL.revokeObjectURL(url)

        message.success('Tasks exported successfully.')
    } catch (error) {
        message.error(error.response?.data?.message || 'Failed to export tasks.')
    } finally {
        exporting.value = false
    }
}

defineExpose({
    setData,
})
</script>
