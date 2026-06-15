<template>
    <div v-if="show" class="social-media-show">
        <Panel :divider="true">
            <template #header>
                <div class="flex items-center justify-between">
                    <h5 class="!mb-0 text-2xl font-bold">Social Media Details</h5>
                    <div class="flex items-center gap-2">
                        <Button icon-left="arrow-left" icon-size="sm" variant="secondary" size="xs" to="/social-media" />
                        <Button
                            v-if="access.includes('update')"
                            icon-left="edit"
                            icon-size="sm"
                            variant="primary"
                            size="xs"
                            :to="`/social-media/${model.id}/edit`"
                        />
                        <Button
                            v-if="access.includes('delete')"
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
                <Label label="Created By" :value="model.creator?.name" />
                <Label label="Active">
                    <span
                        class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium"
                        :class="model.active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'"
                    >
                        {{ model.active ? 'Active' : 'Inactive' }}
                    </span>
                </Label>
                <Label label="Created At" :value="formatDate(model.created_at)" />
                <Label label="Updated At" :value="formatDate(model.updated_at)" />
            </div>
        </Panel>
    </div>

    <div v-else class="flex min-h-[400px] items-center justify-center">
        <Spinner size="md" text="Loading social media details..." centered />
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
const resource = route.meta?.resource || 'social-media'
const { model, show, setData, removeDB, access } = useShowable(resource, 'social_media')

const handleDelete = async () => {
    const id = model.value?.id

    if (id) {
        await removeDB(resource, id, 'social-media')
    }
}

defineExpose({
    setData,
})
</script>
