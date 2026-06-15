<template>
    <Teleport to="body">
        <Transition name="modal-fade">
            <div
                v-if="open"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                @click.self="close"
            >
                <div
                    class="w-full max-w-lg rounded-xl bg-white shadow-2xl"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="task-comment-modal-title"
                >
                    <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4">
                        <div class="min-w-0 flex-1">
                            <p class="mb-0.5 text-xs font-medium text-gray-400">Add Comment</p>
                            <h3 id="task-comment-modal-title" class="truncate text-lg font-bold text-gray-900 !mb-0">
                                {{ taskName || 'Task' }}
                            </h3>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-700"
                            aria-label="Close"
                            @click="close"
                        >
                            <SvgIcon name="x" size="sm" />
                        </button>
                    </div>

                    <form class="space-y-4 px-5 py-4" @submit.prevent="handleSubmit">
                        <div>
                            <label for="quick-comment" class="mb-1 block text-sm font-medium text-gray-700">
                                Comment <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                id="quick-comment"
                                ref="commentInputRef"
                                v-model="comment"
                                rows="4"
                                required
                                placeholder="Write your comment..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary/30"
                            />
                            <p v-if="errors.comment" class="mt-1 text-xs text-red-600">
                                {{ errors.comment[0] }}
                            </p>
                        </div>

                        <div>
                            <label for="quick-comment-attachment" class="mb-1 block text-sm font-medium text-gray-700">
                                Attach file (optional)
                            </label>
                            <input
                                id="quick-comment-attachment"
                                ref="fileInputRef"
                                type="file"
                                :accept="ACCEPTED_ATTACHMENT_TYPES"
                                class="w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100"
                                @change="handleFileChange"
                            />
                            <p v-if="attachmentFile" class="mt-1 truncate text-xs text-gray-500">
                                {{ attachmentFile.name }}
                            </p>
                            <p v-if="errors.attachment" class="mt-1 text-xs text-red-600">
                                {{ errors.attachment[0] }}
                            </p>
                        </div>

                        <div class="flex justify-end gap-3 border-t border-gray-100 pt-4">
                            <Button variant="outline-secondary" size="sm" type="button" @click="close">
                                Cancel
                            </Button>
                            <Button
                                variant="primary"
                                size="sm"
                                type="submit"
                                :loading="isSubmitting"
                                :disabled="!comment.trim()"
                            >
                                Submit
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { nextTick, ref, watch } from 'vue'
import api from '@/services/api'
import { useMessage } from '@/composables/useMessage'
import Button from '@/components/ui/button.vue'
import SvgIcon from '@/components/SvgIcon.vue'
import { ACCEPTED_ATTACHMENT_TYPES } from '@/utils/file'

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    taskId: {
        type: [Number, String],
        default: null,
    },
    taskName: {
        type: String,
        default: '',
    },
})

const emit = defineEmits(['update:open', 'submitted'])

const message = useMessage()

const comment = ref('')
const attachmentFile = ref(null)
const errors = ref({})
const isSubmitting = ref(false)
const commentInputRef = ref(null)
const fileInputRef = ref(null)

watch(
    () => props.open,
    async (isOpen) => {
        document.body.style.overflow = isOpen ? 'hidden' : ''

        if (isOpen) {
            resetForm()
            await nextTick()
            commentInputRef.value?.focus()
        }
    },
)

const resetForm = () => {
    comment.value = ''
    attachmentFile.value = null
    errors.value = {}

    if (fileInputRef.value) {
        fileInputRef.value.value = ''
    }
}

const close = () => {
    emit('update:open', false)
}

const handleFileChange = (event) => {
    attachmentFile.value = event.target.files?.[0] || null
}

const handleSubmit = async () => {
    if (!props.taskId || !comment.value.trim()) {
        return
    }

    isSubmitting.value = true
    errors.value = {}

    const data = new FormData()
    data.append('comment', comment.value)

    if (attachmentFile.value) {
        data.append('attachment', attachmentFile.value)
    }

    try {
        const res = await api.post(`tasks/${props.taskId}/comments`, data, {
            headers: { 'Content-Type': 'multipart/form-data' },
        })

        message.success(res.data.message || 'Comment added successfully.')
        emit('submitted', res.data.model)
        close()
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors || {}
        }

        message.error(error.response?.data?.message || 'Failed to add comment.')
    } finally {
        isSubmitting.value = false
    }
}
</script>

<style scoped>
.modal-fade-enter-active,
.modal-fade-leave-active {
    transition: opacity 0.2s ease;
}

.modal-fade-enter-active > div:last-child,
.modal-fade-leave-active > div:last-child {
    transition: transform 0.2s ease, opacity 0.2s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
    opacity: 0;
}

.modal-fade-enter-from > div:last-child,
.modal-fade-leave-to > div:last-child {
    transform: translateY(12px);
    opacity: 0;
}
</style>
