import { computed, ref, watch } from 'vue'
import api from '@/services/api'
import { useMessage } from '@/composables/useMessage'
import { usePermission } from '@/composables/usePermission'
import { fileNameFromUrl, isImageFile } from '@/utils/file'

export function useTaskDetail(taskId) {
    const message = useMessage()
    const { getAllowedActions } = usePermission()

    const model = ref(null)
    const loading = ref(false)
    const access = ref(getAllowedActions('task'))

    const selectedStatus = ref('')
    const showCompleteModal = ref(false)
    const completeComment = ref('')
    const completeFile = ref(null)
    const completeErrors = ref({})
    const newComment = ref('')
    const commentFile = ref(null)
    const commentErrors = ref({})
    const isSubmittingComment = ref(false)
    const isUpdatingStatus = ref(false)
    const isUpdatingSocialMedia = ref(false)

    const comments = computed(() => model.value?.comments || [])
    const activeSocialMedia = computed(() => model.value?.active_social_media || [])

    const imageAttachments = computed(() =>
        ['image_1', 'image_2', 'image_3'].map((key, index) => {
            const url = model.value?.[`${key}_url`]
            if (isImageFile(url) && url) {
                return {
                    label: `Attachment ${index + 1}`,
                    url,
                    isImage: isImageFile(url),
                    fileName: fileNameFromUrl(url),
                }
            }
            return null
        }).filter(Boolean),
    )
    const otherAttachments = computed(() => {
        return ['image_1', 'image_2', 'image_3'].map((key, index) => {
            const url = model.value?.[`${key}_url`]
            if (!isImageFile(url) && url    ) {
                return {
                    label: `Attachment ${index + 1}`,   
                    url,
                    isImage: isImageFile(url),
                    fileName: fileNameFromUrl(url),
                }
            }else {
                return null
            }
        }).filter(Boolean)
    })

    const loadTask = async (id) => {
        if (!id) {
            return
        }

        loading.value = true

        try {
            const res = await api.get(`tasks/${id}`)
            model.value = res.data.model
            selectedStatus.value = model.value?.status || ''
        } catch (error) {
            message.error(error.response?.data?.message || 'Failed to load task.')
            throw error
        } finally {
            loading.value = false
        }
    }

    watch(
        () => model.value?.status,
        (status) => {
            if (status) {
                selectedStatus.value = status
            }
        },
    )

    const buildStatusFormData = (status, comment = '', file = null) => {
        const data = new FormData()
        data.append('status', status)
        data.append('comment', comment)

        if (file) {
            data.append('attachment', file)
        }

        return data
    }

    const updateStatus = async (id, status, comment = '', file = null) => {
        isUpdatingStatus.value = true
        completeErrors.value = {}

        try {
            const res = await api.patch(`tasks/${id}/status`, buildStatusFormData(status, comment, file), {
                headers: { 'Content-Type': 'multipart/form-data' },
            })

            model.value = res.data.model
            selectedStatus.value = model.value.status
            showCompleteModal.value = false
            completeComment.value = ''
            completeFile.value = null
            message.success(res.data.message || 'Task status updated successfully.')

            return model.value
        } catch (error) {
            selectedStatus.value = model.value?.status || ''

            if (error.response?.status === 422) {
                completeErrors.value = error.response.data.errors || {}
            }

            message.error(error.response?.data?.message || 'Failed to update task status.')
            throw error
        } finally {
            isUpdatingStatus.value = false
        }
    }

    const handleStatusChange = async (id) => {
        if (selectedStatus.value === 'completed') {
            showCompleteModal.value = true
            return
        }

        return updateStatus(id, selectedStatus.value)
    }

    const cancelCompleteModal = () => {
        showCompleteModal.value = false
        completeComment.value = ''
        completeFile.value = null
        completeErrors.value = {}
        selectedStatus.value = model.value?.status || ''
    }

    const submitComplete = async (id) => {
        return updateStatus(id, 'completed', completeComment.value, completeFile.value)
    }

    const isSocialMediaChecked = (socialMediaId) => {
        const values = model.value?.social_media || {}

        return Number(values[String(socialMediaId)] ?? values[socialMediaId] ?? 0) === 1
    }

    const toggleSocialMedia = async (id, socialMediaItem, checked) => {
        isUpdatingSocialMedia.value = true

        try {
            const res = await api.patch(`tasks/${id}/social-media`, {
                social_media_id: socialMediaItem.id,
                value: checked ? 1 : 0,
            })

            model.value = res.data.model
            message.success(res.data.message || 'Social media updated successfully.')

            return model.value
        } catch (error) {
            message.error(error.response?.data?.message || 'Failed to update social media.')
            throw error
        } finally {
            isUpdatingSocialMedia.value = false
        }
    }

    const submitComment = async (id) => {
        isSubmittingComment.value = true
        commentErrors.value = {}

        const data = new FormData()
        data.append('comment', newComment.value)

        if (commentFile.value) {
            data.append('attachment', commentFile.value)
        }

        try {
            const res = await api.post(`tasks/${id}/comments`, data, {
                headers: { 'Content-Type': 'multipart/form-data' },
            })

            model.value.comments = [...(model.value.comments || []), res.data.model]
            newComment.value = ''
            commentFile.value = null
            message.success(res.data.message || 'Comment added successfully.')

            return res.data.model
        } catch (error) {
            if (error.response?.status === 422) {
                commentErrors.value = error.response.data.errors || {}
            }

            message.error(error.response?.data?.message || 'Failed to add comment.')
            throw error
        } finally {
            isSubmittingComment.value = false
        }
    }

    const reset = () => {
        model.value = null
        selectedStatus.value = ''
        showCompleteModal.value = false
        completeComment.value = ''
        completeFile.value = null
        completeErrors.value = {}
        newComment.value = ''
        commentFile.value = null
        commentErrors.value = {}
        isUpdatingSocialMedia.value = false
    }

    return {
        model,
        loading,
        access,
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
        reset,
    }
}

export const priorityClass = (priority) => {
    const classes = {
        low: 'bg-gray-100 text-gray-700',
        medium: 'bg-blue-50 text-blue-700',
        high: 'bg-orange-50 text-orange-700',
        critical: 'bg-red-50 text-red-700',
    }

    return classes[priority] || 'bg-gray-100 text-gray-700'
}

export const statusClass = (status) => {
    const classes = {
        pending: 'bg-yellow-50 text-yellow-800',
        in_progress: 'bg-blue-50 text-blue-700',
        completed: 'bg-green-50 text-green-700',
        on_hold: 'bg-gray-100 text-gray-700',
        cancelled: 'bg-red-50 text-red-700',
    }

    return classes[status] || 'bg-gray-100 text-gray-700'
}

export const formatStatus = (status) => {
    const labels = {
        pending: 'Pending',
        in_progress: 'In Progress',
        completed: 'Completed',
        on_hold: 'On Hold',
        cancelled: 'Cancelled',
    }

    return labels[status] || status || '-'
}

export const formatDateTime = (value) => {
    if (!value) {
        return '-'
    }

    return new Date(value).toLocaleString()
}

export const userInitials = (name) => {
    if (!name) {
        return '?'
    }

    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('')
}
