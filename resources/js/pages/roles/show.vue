<template>
    <div v-if="show" class="role-show">
        <Panel :divider="true">
            <template #header>
                <div class="flex items-center justify-between">
                    <h5 class="!mb-0 text-2xl font-bold">Role Details</h5>
                    <div class="flex items-center gap-2">
                        <Button icon-left="arrow-left" icon-size="sm" variant="secondary" size="xs" to="/roles" />
                        <Button
                            v-if="access.includes('update')"
                            icon-left="edit"
                            icon-size="sm"
                            variant="primary"
                            size="xs"
                            :to="`/roles/${model.id}/edit`"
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
                <Label label="Users" :value="model.users_count ?? 0" />
                <Label label="Created At" :value="formatDate(model.created_at)" />
                <Label label="Updated At" :value="formatDate(model.updated_at)" />
            </div>

            <div class="mt-6">
                <div class="mt-2">
                    <PermissionCheckboxes
                        v-if="model.permission?.length"
                        :model-value="model.permission"
                        disabled
                    />
                    <span v-else class="text-sm text-gray-400">-</span>
                </div>
            </div>
        </Panel>
    </div>

    <div v-else class="flex min-h-[400px] items-center justify-center">
        <Spinner size="md" text="Loading role details..." centered />
    </div>
</template>

<script setup>
import { useRoute } from 'vue-router'
import { useShowable } from '@/composables/useShowable'
import Panel from '@/components/ui/panel.vue'
import Button from '@/components/ui/button.vue'
import Label from '@/components/ui/label.vue'
import Spinner from '@/components/ui/spinner.vue'
import PermissionCheckboxes from '@/components/PermissionCheckboxes.vue'    
import { formatDate } from '@/utils/date'

const route = useRoute()
const resource = route.meta?.resource || 'roles'
const { model, show, setData, removeDB, access } = useShowable(resource, 'role')

const handleDelete = async () => {
    const id = model.value?.id

    if (id) {
        await removeDB(resource, id, 'roles')
    }
}

defineExpose({
    setData,
})
</script>
