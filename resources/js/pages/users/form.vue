<template>
    <div v-if="show" class="user-form">
        <Panel :divider="true">
            <template #header>
                <div class="flex items-center justify-between">
                    <h5 class="!mb-0 font-bold">
                        {{ mode === 'edit' ? 'Edit User' : 'Create New User' }}
                    </h5>
                </div>
            </template>

            <form class="space-y-4" @submit.prevent="handleSave">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Input
                        v-model="form.name"
                        label="Name"
                        placeholder="Enter full name"
                        :required="true"
                        :error="errors.name ? errors.name[0] : null"
                        icon-left="user"
                    />

                    <Input
                        v-model="form.username"
                        label="Username"
                        placeholder="Enter username"
                        :required="true"
                        :error="errors.username ? errors.username[0] : null"
                        icon-left="user"
                    />

                    <Input
                        v-model="form.email"
                        label="Email"
                        type="email"
                        placeholder="Enter email address"
                        :error="errors.email ? errors.email[0] : null"
                        icon-left="mail"
                    />

                    <DynamicDropdown
                        v-model="form.role"
                        label="Role"
                        resource="roles"
                        placeholder="Select a role"
                        :required="true"
                        :remove-null-option="true"
                        :error="errors.role_id ? errors.role_id[0] : null"
                    />

                    <DynamicDropdown
                        v-model="form.parent"
                        label="Parent"
                        resource="users"
                        placeholder="Select parent user"
                        :removable="true"
                        :params="parentSearchParams"
                        :error="errors.parent_id ? errors.parent_id[0] : null"
                    />

                    <DynamicDropdown
                        v-model="form.companies"
                        label="Company Access"
                        resource="companies"
                        placeholder="Select companies"
                        :multiple="true"
                        :error="errors.company_access ? errors.company_access[0] : null"
                    />

                    <Input
                        label="Password"
                        type="text"
                        :placeholder="mode === 'edit' ? 'Leave blank to keep current password' : 'Enter password'"
                        :required="mode === 'create'"
                        :error="errors.password ? errors.password[0] : null"
                        icon-left="lock"
                    />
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
                        {{ mode === 'edit' ? 'Update User' : 'Create User' }}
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
import { computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useFormable } from '@/composables/useFormable'
import Panel from '@/components/ui/panel.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Spinner from '@/components/ui/spinner.vue'
import DynamicDropdown from '@/components/ui/dynamic-dropdown.vue'

const route = useRoute()
const resource = route.meta?.resource || 'users'
const { form, errors, isSaving, show, mode, save, cancel, setData, access } = useFormable(resource, 'users', 'user')

const parentSearchParams = computed(() => {
    if (mode.value === 'edit' && route.params.id) {
        return { exclude_user_id: route.params.id }
    }

    return {}
})

watch(
    () => form.value.role,
    (role) => {
        if (role?.id) {
            form.value.role_id = role.id
        }
    },
    { immediate: true },
)

watch(
    () => form.value.parent,
    (parent) => {
        form.value.parent_id = parent?.id || null
    },
    { immediate: true },
)

watch(
    () => form.value.companies,
    (companies) => {
        form.value.company_access = Array.isArray(companies)
            ? companies.map((company) => company.id)
            : []
    },
    { immediate: true, deep: true },
)

const handleSave = () => {
    save({
        name: form.value.name,
        username: form.value.username,
        email: form.value.email,
        role_id: form.value.role_id,
        parent_id: form.value.parent_id,
        company_access: form.value.company_access,
        password: form.value.password || undefined,
    })
}

defineExpose({
    setData,
})
</script>
