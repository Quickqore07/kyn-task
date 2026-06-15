<template>
    <Teleport to="body">
        <Transition name="modal-fade">
            <div
                v-if="open"
                class="fixed bg-black/50 inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4"
                @click.self="close"
            >
                <div
                    class="flex h-[94vh] w-full max-w-7xl flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:h-[88vh] sm:rounded-2xl"
                    role="dialog"
                    aria-modal="true"
                >
                    <!-- Header -->
                    <div class="flex shrink-0 items-center gap-4 border-b border-gray-200 px-5 py-3.5 sm:px-6">
                        <div class="min-w-0 flex-1">
                            <div class="mb-0.5 flex flex-wrap items-center gap-2">
                                <span class="text-xs font-medium text-gray-400">#{{ taskId }}</span>
                                <span
                                    v-if="panelModel?.status"
                                    class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide"
                                    :class="statusClass(panelModel.status)"
                                >
                                    {{ formatStatus(panelModel.status) }}
                                </span>
                            </div>
                            <h4 class="truncate text-lg font-bold text-gray-900 sm:text-xl !mb-0">
                                {{ panelModel?.name || taskName || 'Task Details' }}
                            </h4>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            <Button
                                v-if="canUpdate"
                                icon-left="edit"
                                icon-size="sm"
                                variant="outline-secondary"
                                size="xs"
                                :to="`/tasks/${taskId}/edit`"
                                @click="close"
                            />
                            <router-link
                                :to="`/tasks/${taskId}`"
                                class="hidden rounded-lg px-2.5 py-1.5 text-xs font-medium text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-800 sm:inline-block"
                                title="Open full page"
                                @click="close"
                            >
                                Open
                            </router-link>
                            <button
                                type="button"
                                class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-700"
                                aria-label="Close"
                                @click="close"
                            >
                                <SvgIcon name="x" size="sm" />
                            </button>
                        </div>
                    </div>

                    <!-- Body -->
                    <div class="min-h-0 flex-1">
                        <TaskDetailPanel
                            v-if="taskId && open"
                            :key="taskId"
                            :task-id="taskId"
                            @loaded="handleLoaded"
                            @updated="handleUpdated"
                        />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { usePermission } from '@/composables/usePermission'
import { statusClass, formatStatus } from '@/composables/useTaskDetail'
import TaskDetailPanel from '@/components/tasks/task-detail-panel.vue'
import Button from '@/components/ui/button.vue'
import SvgIcon from '@/components/SvgIcon.vue'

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

const emit = defineEmits(['update:open', 'updated'])

const { can } = usePermission()
const canUpdate = computed(() => can('task', 'update'))
const panelModel = ref(null)

watch(
    () => props.open,
    (isOpen) => {
        document.body.style.overflow = isOpen ? 'hidden' : ''

        if (!isOpen) {
            panelModel.value = null
        }
    },
)

const close = () => {
    emit('update:open', false)
}

const handleLoaded = (model) => {
    panelModel.value = model
}

const handleUpdated = (model) => {
    panelModel.value = model
    emit('updated', model)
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
