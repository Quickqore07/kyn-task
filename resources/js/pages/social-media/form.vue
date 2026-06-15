<template>
    <div v-if="show" class="social-media-form">
        <Panel :divider="true">
            <template #header>
                <div class="flex items-center justify-between">
                    <h5 class="!mb-0 font-bold">
                        {{ mode === 'edit' ? 'Edit Social Media' : 'Create New Social Media' }}
                    </h5>
                </div>
            </template>

            <form class="space-y-4" @submit.prevent="handleSave">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Input
                        v-model="form.name"
                        label="Name"
                        placeholder="Enter social media name"
                        :required="true"
                        :error="errors.name ? errors.name[0] : null"
                        icon-left="share"
                    />

                    <div class="flex flex-col">
                        <label for="active" class="mb-1 block text-sm font-medium text-gray-700">
                            Active
                            <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="active"
                            v-model="form.active"
                            required
                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:outline-none"
                        >
                            <option :value="1">Active</option>
                            <option :value="0">Inactive</option>
                        </select>
                        <p v-if="errors.active" class="mt-1 text-xs text-red-600">
                            {{ errors.active[0] }}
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
                        {{ mode === 'edit' ? 'Update Social Media' : 'Create Social Media' }}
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
import { useRoute } from 'vue-router'
import { useFormable } from '@/composables/useFormable'
import Panel from '@/components/ui/panel.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Spinner from '@/components/ui/spinner.vue'

const route = useRoute()
const resource = route.meta?.resource || 'social-media'
const { form, errors, isSaving, show, mode, save, cancel, setData, access } = useFormable(resource, 'social-media', 'social_media')

const handleSave = () => {
    save({
        name: form.value.name,
        active: Boolean(Number(form.value.active)),
    })
}

defineExpose({
    setData,
})
</script>
