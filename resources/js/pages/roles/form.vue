<template>
    <div v-if="show" class="role-form">
        <Panel :divider="true">
            <template #header>
                <div class="flex items-center justify-between">
                    <h5 class="!mb-0 font-bold">
                        {{ mode === 'edit' ? 'Edit Role' : 'Create New Role' }}
                    </h5>
                </div>
            </template>

            <form class="space-y-4" @submit.prevent="handleSave">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Input
                        v-model="form.name"
                        label="Name"
                        placeholder="Enter role name"
                        :required="true"
                        :error="errors.name ? errors.name[0] : null"
                        icon-left="lock"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Permissions
                        <span class="text-red-500">*</span>
                    </label>
                    <PermissionCheckboxes v-model="form.permission" />
                    <p v-if="errors.permission" class="mt-1 text-xs text-red-600">
                        {{ errors.permission[0] }}
                    </p>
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
                        {{ mode === 'edit' ? 'Update Role' : 'Create Role' }}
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
import { permissionsToPayload } from '@/utils/api'
import Panel from '@/components/ui/panel.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Spinner from '@/components/ui/spinner.vue'
import PermissionCheckboxes from '@/components/PermissionCheckboxes.vue'

const route = useRoute()
const resource = route.meta?.resource || 'roles'
const { form, errors, isSaving, show, mode, save, cancel, setData, access } = useFormable(resource, 'roles', 'role')

const handleSave = () => {
    save({
        name: form.value.name,
        permission: permissionsToPayload(form.value.permission || []),
    })
}

defineExpose({
    setData,
})
</script>
