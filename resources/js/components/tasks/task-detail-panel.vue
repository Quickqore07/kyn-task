<template>
    <div class="flex h-full min-h-[520px] flex-col">
        <div v-if="loading" class="flex flex-1 items-center justify-center">
                <Spinner size="md" text="Loading task..." centered />
        </div>

        <template v-else-if="model">
            <div class="flex min-h-0 flex-1 flex-col lg:flex-row">
                <!-- Main content -->
                <div class="flex min-h-0 flex-1 flex-col border-b border-gray-200 lg:border-b-0 lg:border-r">
                    <!-- Description -->
                    <div class="shrink-0 border-b border-gray-100 px-6 py-4">
                        <h6 class="mb-2 text-xs font-semibold tracking-wider text-gray-500">Description</h6>
                        <p class="whitespace-pre-wrap text-sm leading-relaxed text-gray-800 !mb-0">
                            {{ model.description || 'No description provided.' }}
                        </p>
                        <div v-if="otherAttachments.length > 0" class="flex flex-wrap gap-3">
                            <div v-for="attachment in otherAttachments" :key="attachment.label" class="mt-4 flex flex-wrap gap-3">
                                <a :href="attachment.url" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-primary transition-shadow hover:shadow-md hover:underline">
                                    {{ renderAttachmentName(attachment) }}
                                </a>
                            </div>
                        </div>

                        <div
                            v-if="imageAttachments.some((attachment) => attachment.url)"
                            class="mt-4 flex flex-wrap gap-3"
                        >
                            <template
                                v-for="attachment in imageAttachments.filter((item) => item.url)"
                                :key="attachment.label"
                            >
                                <a
                                    v-if="attachment.isImage"
                                    :href="attachment.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="block overflow-hidden rounded-lg border border-gray-200 transition-shadow hover:shadow-md"
                                >
                                    <img
                                        :src="attachment.url"
                                        :alt="attachment.label"
                                        class="!h-20 w-auto object-cover"
                                    />
                                </a>
                                <a
                                    v-else
                                    :href="attachment.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-primary transition-shadow hover:shadow-md hover:underline"
                                >
                                    {{ renderAttachmentName(attachment) }}
                                </a>
                            </template>
                        </div>
                    </div>

                    <!-- Activity -->
                    <div class="flex min-h-0 flex-1 flex-col">
                        <div class="shrink-0 px-6 pb-2 pt-4">
                            <h6 class="text-xs font-semibold tracking-wider text-gray-500">Activity</h6>
                        </div>

                        <div
                            v-if="canComment"
                            class="shrink-0 border-t border-gray-200 bg-gray-50/80 px-6 py-4"
                        >
                            <form @submit.prevent="handleSubmitComment">
                                <div class="flex gap-3">
                                    <div
                                        class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white"
                                    >
                                        {{ userInitials(currentUserName) }}
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <textarea
                                            v-model="newComment"
                                            rows="2"
                                            placeholder="Add a comment..."
                                            class="w-full resize-none rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary/30"
                                        />

                                        <p v-if="commentErrors.comment" class="mt-1 text-xs text-red-600">
                                            {{ commentErrors.comment[0] }}
                                        </p>

                                        <div class="mt-2 flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-3">
                                                <label
                                                    for="task-detail-comment-file"
                                                    class="cursor-pointer text-xs font-medium text-gray-600 hover:text-primary"
                                                >
                                                    Attach file
                                                </label>
                                                <input
                                                    id="task-detail-comment-file"
                                                    type="file"
                                                    class="hidden"
                                                    :accept="acceptedFileTypes"
                                                    @change="handleCommentFileChange"
                                                />
                                                <span v-if="commentFile" class="truncate text-xs text-gray-500">
                                                    {{ commentFile.name }}
                                                </span>
                                                <p v-if="commentErrors.attachment" class="text-xs text-red-600">
                                                    {{ commentErrors.attachment[0] }}
                                                </p>
                                            </div>

                                            <Button
                                                variant="primary"
                                                size="sm"
                                                type="submit"
                                                :loading="isSubmittingComment"
                                                :disabled="!newComment.trim()"
                                            >
                                                Comment
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <div class="min-h-0 flex-1 overflow-y-auto px-6 py-4 max-h-[400px]">
                            <div v-if="timelineComments.length" class="pb-4">
                                <div
                                    v-for="(comment, index) in timelineComments"
                                    :key="comment.id"
                                    class="relative flex gap-3"
                                    :class="index < timelineComments.length - 1 ? 'pb-6' : ''"
                                >
                                    <div class="flex flex-col items-center min-w-8">
                                        <div
                                            v-if="comment.type === 'activity'"
                                            class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gray-200 ring-4 ring-white"
                                        >
                                            <span class="h-2 w-2 rounded-full bg-gray-400" />
                                        </div>
                                        <div
                                            v-else
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white ring-4 ring-white"
                                        >
                                            {{ userInitials(comment.creator?.name) }}
                                        </div>
                                        <div
                                            v-if="index < timelineComments.length - 1"
                                            class="mt-2 w-px flex-1 bg-gray-200"
                                        />
                                    </div>

                                    <div class="min-w-0 flex-1 pt-0.5">
                                        <div class="mb-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                                            <span class="text-sm font-semibold text-gray-900">
                                                {{
                                                    comment.type === 'activity'
                                                        ? 'System'
                                                        : comment.creator?.name || 'Unknown User'
                                                }}
                                            </span>
                                            <span
                                                v-if="comment.type === 'activity'"
                                                class="rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide text-gray-500"
                                            >
                                                Activity
                                            </span>
                                            <span class="text-xs text-gray-400">
                                                {{ formatDateTime(comment.created_at) }}
                                            </span>
                                        </div>

                                        <p
                                            class="whitespace-pre-wrap text-sm leading-relaxed"
                                            :class="comment.type === 'activity' ? 'text-gray-600' : 'text-gray-800'"
                                        >
                                            {{ comment.comment }}
                                        </p>

                                        <a
                                            v-if="comment.attachment_url"
                                            :href="comment.attachment_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="mt-2 inline-flex items-center rounded border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-primary hover:bg-gray-50"
                                        >
                                            View attachment
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <p v-else class="pb-6 text-sm text-gray-400">No activity yet.</p>
                        </div>

                        <!-- Comment box pinned to bottom -->
                       
                    </div>
                </div>

                <!-- Sidebar -->
                <aside class="flex w-full shrink-0 flex-col bg-slate-50 lg:w-72 xl:w-80">
                    <div class="border-b border-gray-200 p-5">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">Status</p>

                        <select
                            v-if="canChangeStatus"
                            id="task-detail-status"
                            v-model="selectedStatus"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm font-medium shadow-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary/30"
                            :disabled="isUpdatingStatus"
                            @change="onStatusChange"
                        >
                            <option v-for="status in model.statuses" :key="status.value" :value="status.value">
                                {{ status.label }}
                            </option>
                        </select>

                        <span
                            v-else
                            class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold"
                            :class="statusClass(model.status)"
                        >
                            {{ formatStatus(model.status) }}
                        </span>
                    </div>

                    <div class="flex-1 overflow-y-auto p-5">
                        <p class="mb-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Details</p>

                        <dl class="space-y-4">
                            <div v-for="detail in detailRows" :key="detail.label" class="grid grid-cols-[110px_1fr] gap-2 text-sm">
                                <dt class="text-gray-500">{{ detail.label }}</dt>
                                <dd class="min-w-0 font-medium text-gray-900">
                                    <span
                                        v-if="detail.badge"
                                        class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium capitalize"
                                        :class="detail.badgeClass"
                                    >
                                        {{ detail.value }}
                                    </span>
                                    <span v-else>{{ detail.value }}</span>
                                </dd>
                            </div>
                        </dl>

                        <div v-if="activeSocialMedia.length" class="mt-6">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Social Media</p>
                            <div class="space-y-2">
                                <label
                                    v-for="item in activeSocialMedia"
                                    :key="item.id"
                                    class="flex items-center gap-2 text-sm text-gray-700"
                                >
                                    <input
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                                        :checked="isSocialMediaChecked(item.id)"
                                        :disabled="!canUpdateSocialMedia || isUpdatingSocialMedia || model.status === 'completed'" 
                                        @change="onSocialMediaToggle(item, $event)"
                                    />
                                    <span>{{ item.name }}</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-gray-200 px-5 py-3 text-[11px] leading-relaxed text-gray-400">
                        <p>Created {{ formatDateTime(model.created_at) }}</p>
                        <p>Updated {{ formatDateTime(model.updated_at) }}</p>
                    </div>
                </aside>
            </div>
        </template>

        <!-- Complete modal -->
        <div
            v-if="showCompleteModal"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4"
            @click.self="cancelCompleteModal"
        >
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-2xl">
                <h3 class="mb-1 text-lg font-bold text-gray-900">Complete Task</h3>
                <p class="mb-5 text-sm text-gray-600">
                    A comment is required to mark this task as completed. The end date will be set automatically.
                </p>

                <form class="space-y-4" @submit.prevent="handleSubmitComplete">
                    <div>
                        <label for="complete-comment" class="mb-1 block text-sm font-medium text-gray-700">
                            Comment <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            id="complete-comment"
                            v-model="completeComment"
                            rows="4"
                            required
                            placeholder="Describe what was completed..."
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary/30"
                        />
                        <p v-if="completeErrors.comment" class="mt-1 text-xs text-red-600">
                            {{ completeErrors.comment[0] }}
                        </p>
                    </div>

                    <div>
                        <label for="complete-attachment" class="mb-1 block text-sm font-medium text-gray-700">
                            Attach file (optional)
                        </label>
                        <input
                            id="complete-attachment"
                            type="file"
                            :accept="acceptedFileTypes"
                            class="w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100"
                            @change="handleCompleteFileChange"
                        />
                        <p v-if="completeErrors.attachment" class="mt-1 text-xs text-red-600">
                            {{ completeErrors.attachment[0] }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 pt-1">
                        <Button variant="outline-secondary" size="sm" type="button" @click="cancelCompleteModal">
                            Cancel
                        </Button>
                        <Button variant="primary" size="sm" type="submit" :loading="isUpdatingStatus">
                            Mark as Completed
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { usePermission } from '@/composables/usePermission'
import {
    useTaskDetail,
    priorityClass,
    statusClass,
    formatStatus,
    formatDateTime,
    userInitials,
} from '@/composables/useTaskDetail'
import Button from '@/components/ui/button.vue'
import Spinner from '@/components/ui/spinner.vue'
import { formatDate } from '@/utils/date'
import { ACCEPTED_ATTACHMENT_TYPES } from '@/utils/file'

const props = defineProps({
    taskId: {
        type: [Number, String],
        required: true,
    },
})

const emit = defineEmits(['updated', 'loaded'])

const authStore = useAuthStore()
const { can } = usePermission()
const currentUserName = computed(() => authStore.user?.name || '')

const canComment = computed(() => can('task', 'comment') || can('task', 'update'))
const canChangeStatus = computed(() => can('task', 'change-status') || can('task', 'update'))
const canUpdateSocialMedia = computed(() => can('task', 'update'))

const {
    model,
    loading,
    comments,
    activeSocialMedia,
    imageAttachments,
    otherAttachments,
    selectedStatus,
    showCompleteModal,
    completeComment,
    completeFile,
    completeErrors,
    newComment,
    commentFile,
    commentErrors,
    isSubmittingComment,
    isUpdatingStatus,
    isUpdatingSocialMedia,
    loadTask,
    handleStatusChange,
    cancelCompleteModal,
    submitComplete,
    isSocialMediaChecked,
    toggleSocialMedia,
    submitComment,
} = useTaskDetail()

const acceptedFileTypes = ACCEPTED_ATTACHMENT_TYPES

const timelineComments = computed(() => [...(comments.value || [])].reverse())

const formatAssignees = (assignees) => {
    if (!Array.isArray(assignees) || assignees.length === 0) {
        return 'Unassigned'
    }

    return assignees.map((assignee) => assignee.name).join(', ')
}

const detailRows = computed(() => {
    if (!model.value) {
        return []
    }

    return [
        { label: 'Company', value: model.value.company?.name || '-' },
        { label: 'Task Type', value: model.value.task_type?.name || '-' },
        { label: 'Assignees', value: formatAssignees(model.value.assignees) },
        {
            label: 'Priority',
            value: model.value.priority || '-',
            badge: true,
            badgeClass: priorityClass(model.value.priority),
        },
        { label: 'Start Date', value: formatDate(model.value.start_date) },
        { label: 'End Date', value: formatDate(model.value.end_date) },
        { label: 'Expected End', value: formatDate(model.value.expected_end_date) },
        { label: 'Created By', value: model.value.creator?.name || '-' },
        { label: 'Updated By', value: model.value.updater?.name || '-' },
    ]
})

watch(
    () => props.taskId,
    async (taskId) => {
        if (taskId) {
            await loadTask(taskId)
            if (model.value) {
                emit('loaded', model.value)
            }
        }
    },
    { immediate: true },
)

const onStatusChange = async () => {
    try {
        const updated = await handleStatusChange(props.taskId)

        if (updated) {
            emit('updated', updated)
        }
    } catch {
        // handled in composable
    }
}

const onSocialMediaToggle = async (item, event) => {
    try {
        const updated = await toggleSocialMedia(props.taskId, item, event.target.checked)

        if (updated) {
            emit('updated', updated)
        }
    } catch {
        event.target.checked = isSocialMediaChecked(item.id)
    }
}

const handleSubmitComment = async () => {
    await submitComment(props.taskId)
}

const handleSubmitComplete = async () => {
    const updated = await submitComplete(props.taskId)

    if (updated) {
        emit('updated', updated)
    }
}

const handleCommentFileChange = (event) => {
    commentFile.value = event.target.files?.[0] || null
}

const handleCompleteFileChange = (event) => {
    completeFile.value = event.target.files?.[0] || null
}

const renderAttachmentName = (attachment) => {
    if (attachment.isImage) {
        return attachment.label
    }
    let arr = attachment.fileName.split('_')
    if(arr.length > 1) {
        arr.shift()
        return arr.join('_')
    }
    return arr[0]
}
</script>
