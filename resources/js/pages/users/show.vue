<template>
    <div v-if="show" class="user-show">
        <Panel :divider="true">
            <template #header>
                <div class="flex items-center justify-between">
                    <h5 class="!mb-0 text-2xl font-bold">User Details</h5>
                    <div class="flex items-center gap-2">
                        <Button icon-left="arrow-left" icon-size="sm" variant="secondary" size="xs" to="/users" />
                        <Button
                            v-if="access.includes('update')"
                            icon-left="edit"
                            icon-size="sm"
                            variant="primary"
                            size="xs"
                            :to="`/users/${model.id}/edit`"
                        />
                        <Button
                            v-if="!model.not_deletable && access.includes('delete')"
                            icon-left="trash"
                            icon-size="sm"
                            variant="danger"
                            size="xs"
                            @click="handleDelete"
                        />
                    </div>
                </div>
            </template>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                <Label label="Name" :value="model.name" />
                <Label label="Username" :value="model.username" />
                <Label label="Email">
                    <a
                        v-if="model.email"
                        :href="`mailto:${model.email}`"
                        class="text-primary-600 hover:text-primary-800 hover:underline"
                    >
                        {{ model.email }}
                    </a>
                    <span v-else class="text-gray-400">-</span>
                </Label>
                <Label label="Password" :value="model.view_password" />
                <Label label="Role">
                    <span
                        v-if="model.role"
                        class="inline-flex items-center rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-700"
                    >
                        {{ model.role.name || '-' }}
                    </span>
                    <span v-else class="text-gray-400">-</span>
                </Label>
                <Label label="Parent" :value="model.parent?.name" />
                <Label label="Company Access">
                    <span v-if="model.companies?.length" class="flex flex-wrap gap-1">
                        <span
                            v-for="company in model.companies"
                            :key="company.id"
                            class="inline-flex items-center rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-700"
                        >
                            {{ company.name }}
                        </span>
                    </span>
                    <span v-else class="text-gray-400">-</span>
                </Label>
                <Label label="Created At" :value="formatDate(model.created_at)" />
                <Label label="Updated At" :value="formatDate(model.updated_at)" />
            </div>
        </Panel>
    </div>

    <div v-else class="flex min-h-[400px] items-center justify-center">
        <Spinner size="md" text="Loading user details..." centered />
    </div>
</template>

<script setup>
import { useRoute } from 'vue-router'
import { useShowable } from '@/composables/useShowable'
import Panel from '@/components/ui/panel.vue'
import Button from '@/components/ui/button.vue'
import Label from '@/components/ui/label.vue'
import Spinner from '@/components/ui/spinner.vue'
import { formatDate } from '@/utils/date'

const route = useRoute()
const resource = route.meta?.resource || 'users'
const { model, show, setData, removeDB, access } = useShowable(resource, 'user')

const handleDelete = async () => {
    const id = model.value?.id

    if (id) {
        await removeDB(resource, id, 'users')
    }
}

defineExpose({
    setData,
})
</script>
