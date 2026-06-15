<template>
    <div v-if="show" class="task-form">
        <Panel :divider="true">
            <template #header>
                <div class="flex items-center justify-between">
                    <h5 class="!mb-0 font-bold">
                        {{ mode === 'edit' ? 'Edit Task' : 'Create New Task' }}
                    </h5>
                </div>
            </template>

            <form class="space-y-4" @submit.prevent="handleSave">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Input
                        v-model="form.name"
                        label="Name"
                        placeholder="Enter task name"
                        :required="true"
                        :error="errors.name ? errors.name[0] : null"
                        icon-left="clipboard"
                    />

                    <div class="flex flex-col">
                        <label for="priority" class="mb-1 block text-sm font-medium text-gray-700">
                            Priority
                            <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="priority"
                            v-model="form.priority"
                            required
                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm capitalize focus:border-primary focus:outline-none"
                        >
                            <option v-for="priority in form.priorities" :key="priority" :value="priority">
                                {{ priority }}
                            </option>
                        </select>
                        <p v-if="errors.priority" class="mt-1 text-xs text-red-600">
                            {{ errors.priority[0] }}
                        </p>
                    </div>
                    <div class="flex flex-col md:col-span-2">
                        <label for="description" class="mb-1 block text-sm font-medium text-gray-700">
                            Description
                        </label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
                            placeholder="Enter task description"
                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:outline-none"
                        />
                        <p v-if="errors.description" class="mt-1 text-xs text-red-600">
                            {{ errors.description[0] }}
                        </p>
                    </div>

                    <Input
                        v-model="form.start_date"
                        label="Start Date"
                        type="date"
                        :error="errors.start_date ? errors.start_date[0] : null"
                    />

                    <Input
                        v-model="form.expected_end_date"
                        label="Expected End Date"
                        type="date"
                        :error="errors.expected_end_date ? errors.expected_end_date[0] : null"
                    />

                    <DynamicDropdown
                        v-model="form.company"
                        label="Company"
                        resource="companies"
                        placeholder="Select company"
                        :required="true"
                        :remove-null-option="true"
                        :error="errors.company_id ? errors.company_id[0] : null"
                    />

                    <DynamicDropdown
                        v-model="form.task_type"
                        label="Task Type"
                        resource="task-types"
                        placeholder="Select task type"
                        :error="errors.task_type_id ? errors.task_type_id[0] : null"
                    />

                    <DynamicDropdown
                        v-model="form.assignees"
                        label="Assign To"
                        resource="users"
                        placeholder="Unassigned"
                        :multiple="true"
                        :error="errors.assign_to ? errors.assign_to[0] : null"
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div v-for="attachmentField in attachmentFields" :key="attachmentField.key" class="flex flex-col">
                        <label :for="attachmentField.key" class="mb-1 block text-sm font-medium text-gray-700">
                            {{ attachmentField.label }}
                        </label>
                        <div
                            v-if="attachmentField.preview"
                            class="mb-2"
                        >
                            <img
                                :src="attachmentField.preview"
                                :alt="attachmentField.label"
                                class="!h-32 !w-auto object-cover"
                            />
                        </div>
                        <div
                            v-else-if="attachmentField.fileName"
                            class="mb-2 flex items-center gap-2 rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700"
                        >
                            <a
                                v-if="attachmentField.url"
                                :href="attachmentField.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="truncate text-primary hover:underline"
                            >
                                {{ renderAttachmentName(attachmentField) }}
                            </a>
                            <span v-else class="truncate">{{ attachmentField.fileName }}</span>
                        </div>
                        <input
                            :id="attachmentField.key"
                            type="file"
                            :accept="acceptedFileTypes"
                            class="w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100"
                            @change="handleAttachmentChange(attachmentField.key, $event)"
                        />
                        <p v-if="errors[attachmentField.key]" class="mt-1 text-xs text-red-600">
                            {{ errors[attachmentField.key][0] }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4">
                    <Button variant="outline-secondary" size="md" type="button" @click="cancel">
                        Cancel
                    </Button>
                    <Button
                        variant="primary"
                        size="md"
                        type="submit"
                        :loading="isSaving"
                        v-if="mode === 'create' ? access.includes('create') : access.includes('update')"
                    >
                        {{ mode === 'edit' ? 'Update Task' : 'Create Task' }}
                    </Button>
                </div>
            </form>
        </Panel>
    </div>

    <div v-else class="flex min-h-[400px] items-center justify-center">
        <Spinner size="md" text="Loading form..." centered />
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useFormable } from '@/composables/useFormable'
import { useMessage } from '@/composables/useMessage'
import api from '@/services/api'
import Panel from '@/components/ui/panel.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Spinner from '@/components/ui/spinner.vue'
import DynamicDropdown from '@/components/ui/dynamic-dropdown.vue'
import { ACCEPTED_ATTACHMENT_TYPES, fileNameFromUrl, isImageFile } from '@/utils/file'

const route = useRoute()
const router = useRouter()
const message = useMessage()
const resource = route.meta?.resource || 'tasks'
const { form, errors, isSaving, show, mode, cancel, setData, access } = useFormable(resource, 'tasks', 'task')

watch(
    () => form.value.company,
    (company) => {
        form.value.company_id = company?.id || ''
    },
    { immediate: true },
)

watch(
    () => form.value.task_type,
    (taskType) => {
        form.value.task_type_id = taskType?.id || ''
    },
    { immediate: true },
)

watch(
    () => form.value.assignees,
    (assignees) => {
        form.value.assign_to = Array.isArray(assignees)
            ? assignees.map((user) => user.id)
            : []
    },
    { immediate: true, deep: true },
)

const acceptedFileTypes = ACCEPTED_ATTACHMENT_TYPES

const attachmentFiles = ref({
    image_1: null,
    image_2: null,
    image_3: null,
})

const attachmentPreviews = ref({
    image_1: '',
    image_2: '',
    image_3: '',
})

const attachmentFields = computed(() =>
    ['image_1', 'image_2', 'image_3'].map((key, index) => {
        const file = attachmentFiles.value[key]
        const existingUrl = form.value[`${key}_url`]
        const previewUrl = attachmentPreviews.value[key]

        if (file) {
            const isImage = isImageFile(file)

            return {
                key,
                label: `Attachment ${index + 1}`,
                preview: isImage ? previewUrl : null,
                fileName: isImage ? null : file.name,
                url: null,
            }
        }

        if (existingUrl) {
            const isImage = isImageFile(existingUrl)

            return {
                key,
                label: `Attachment ${index + 1}`,
                preview: isImage ? existingUrl : null,
                fileName: isImage ? null : fileNameFromUrl(existingUrl),
                url: existingUrl,
            }
        }

        return {
            key,
            label: `Attachment ${index + 1}`,
            preview: null,
            fileName: null,
            url: null,
        }
    }),
)

const renderAttachmentName = (attachment) => {
    let arr = attachment.fileName.split('_')
    if(arr.length > 1) {
        arr.shift()
        return arr.join('_')
    }
    return arr[0]
}

const handleAttachmentChange = (field, event) => {
    const file = event.target.files?.[0] || null
    attachmentFiles.value[field] = file

    if (file && isImageFile(file)) {
        attachmentPreviews.value[field] = URL.createObjectURL(file)
    } else {
        attachmentPreviews.value[field] = ''
    }
}

const buildFormData = () => {
    const data = new FormData()

    data.append('name', form.value.name)
    data.append('description', form.value.description || '')
    data.append('start_date', form.value.start_date || '')
    data.append('end_date', form.value.end_date || '')
    data.append('expected_end_date', form.value.expected_end_date || '')
    data.append('priority', form.value.priority)
    data.append('status', form.value.status)
    for (const assigneeId of form.value.assign_to || []) {
        data.append('assign_to[]', assigneeId)
    }
    data.append('company_id', form.value.company_id || '')
    data.append('task_type_id', form.value.task_type_id || '')

    for (const field of ['image_1', 'image_2', 'image_3']) {
        if (attachmentFiles.value[field]) {
            data.append(field, attachmentFiles.value[field])
        }
    }

    if (mode.value === 'edit') {
        data.append('_method', 'PUT')
    }

    return data
}

const handleSave = async () => {
    isSaving.value = true
    errors.value = {}

    const url = mode.value === 'edit' ? `tasks/${route.params.id}` : 'tasks'
    const method = mode.value === 'edit' ? 'post' : 'post'

    try {
        const res = await api.post(url, buildFormData(), {
            headers: { 'Content-Type': 'multipart/form-data' },
        })

        message.success('Saved successfully')
        router.push(`/tasks/${res.data.id}`)
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors || {}
        }
        message.error(error.response?.data?.message || 'Something went wrong.')
    } finally {
        isSaving.value = false
    }
}

defineExpose({
    setData,
})
</script>
