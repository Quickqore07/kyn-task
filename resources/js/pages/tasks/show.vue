<template>
    <div class="task-show">
        <Panel v-if="model" :divider="true" class="mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="mb-1 text-xs font-medium text-gray-500">Task #{{ model.task_number }}</p>
                        <h5 class="!mb-0 text-2xl font-bold">{{ model.name }}</h5>
                    </div>
                    <div class="flex items-center gap-2">
                        <Button icon-left="arrow-left" icon-size="sm" variant="secondary" size="xs" to="/tasks" />
                        <Button
                            v-if="access.includes('update')"
                            icon-left="edit"
                            icon-size="sm"
                            variant="primary"
                            size="xs"
                            :to="`/tasks/${model.id}/edit`"
                        />
                    </div>
                </div>
        </Panel>

        <Panel :divider="false" class="overflow-hidden !p-0">
            <div class="min-h-[640px]">
                <TaskDetailPanel :task-id="route.params.id" @loaded="handleLoaded" />
            </div>
        </Panel>
    </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute } from 'vue-router'
import { usePermission } from '@/composables/usePermission'
import TaskDetailPanel from '@/components/tasks/task-detail-panel.vue'
import Panel from '@/components/ui/panel.vue'
import Button from '@/components/ui/button.vue'

const route = useRoute()
const { getAllowedActions } = usePermission()

const model = ref(null)
const access = ref(getAllowedActions('task'))

const handleLoaded = (task) => {
    model.value = task
}

defineExpose({
    setData: (res) => {
        model.value = res.data?.model || res.model
    },
})
</script>
