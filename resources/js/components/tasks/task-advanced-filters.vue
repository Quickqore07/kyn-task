<template>
    <Panel>
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div v-if="hasActiveFilters" class="flex items-center gap-2">
                    <span class="rounded-full bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700">
                        {{ activeFilterCount }} active
                    </span>
                    <Button
                        type="button"
                        variant="secondary"
                        size="xs"
                        @click="clearFilters"
                    >
                        Clear
                    </Button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
                <DynamicDropdown
                    v-model="filters.assignees"
                    label="Assigned To"
                    resource="users"
                    column="name"
                    display-name="name"
                    placeholder="All users"
                    :multiple="true"
                    :searchable="true"
                />

                <DynamicDropdown
                    v-model="filters.taskType"
                    label="Task Type"
                    resource="task-types"
                    column="name"
                    display-name="name"
                    placeholder="All task types"
                    :multiple="true"
                    :searchable="true"
                />

                <DynamicDropdown
                    v-model="filters.company"
                    label="Company"
                    resource="companies"
                    column="name"
                    display-name="name"
                    placeholder="All companies"
                    :multiple="true"
                    :searchable="true"
                />

                <DynamicDropdown
                    v-model="filters.status"
                    label="Status"
                    :custom-options="statusOptions"
                    display-name="name"
                    placeholder="All statuses"
                    :multiple="true"
                    :searchable="true"
                    :remove-null-option="true"
                />

                <DynamicDropdown
                    v-model="filters.priority"
                    label="Priority"
                    :custom-options="priorityOptions"
                    display-name="name"
                    placeholder="All priorities"
                    :multiple="true"
                    :searchable="true"
                    :remove-null-option="true"
                />

                <div class="flex flex-col gap-1.5">
                    <label for="due-date-preset" class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                        Due Date
                    </label>
                    <select
                        id="due-date-preset"
                        v-model="filters.dueDatePreset"
                        class="filterable-select w-full"
                        @change="onDueDatePresetChange"
                    >
                        <option value="">All due dates</option>
                        <option value="overdue">Overdue</option>
                        <option value="today">Due today</option>
                        <option value="this_week">Due this week</option>
                        <option value="this_month">Due this month</option>
                        <option value="custom">Custom range</option>
                    </select>
                </div>
                <template
                    v-if="filters.dueDatePreset === 'custom'"
                >
                    <Input
                        v-model="filters.dueDateFrom"
                        label="Due from"
                        type="date"
                        size="sm"
                        block
                    />
                    <Input
                        v-model="filters.dueDateTo"
                        label="Due to"
                        type="date"
                        size="sm"
                        block
                    />
                </template>
            </div>


            <div class="flex justify-end">
                <Button
                    type="button"
                    variant="outline-primary"
                    size="sm"
                    icon-left="filter"
                    icon-size="sm"
                    @click="applyFilters"
                >
                    Apply Advanced Filters
                </Button>
            </div>
        </div>
    </Panel>
</template>

<script setup>
import { computed, reactive } from 'vue'
import Panel from '@/components/ui/panel.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import DynamicDropdown from '@/components/ui/dynamic-dropdown.vue'
import { useMessage } from '@/composables/useMessage'

const message = useMessage()

const emit = defineEmits(['apply', 'clear'])

const QUICK_FILTER_COLUMNS = [
    'assignees.id',
    'task_type_id',
    'company_id',
    'status',
    'priority',
    'expected_end_date',
]

const statusOptions = [
    { id: 'pending', name: 'Pending' },
    { id: 'in_progress', name: 'In Progress' },
    { id: 'completed', name: 'Completed' },
    { id: 'on_hold', name: 'On Hold' },
    { id: 'cancelled', name: 'Cancelled' },
]

const priorityOptions = [
    { id: 'low', name: 'Low' },
    { id: 'medium', name: 'Medium' },
    { id: 'high', name: 'High' },
    { id: 'critical', name: 'Critical' },
]

const operatorIncludes = {
    name: 'includes',
    label: 'Includes',
    parent: ['lookup', 'lookup_only', 'dropdown'],
    component: 'lookup',
}

const operatorInPeriod = {
    name: 'in_the_peroid',
    label: 'In The Period',
    parent: ['datetime'],
    component: 'datetime_2',
}

const operatorBetweenDate = {
    name: 'between_date',
    label: 'Between Date',
    parent: ['datetime'],
    component: 'datetime_5',
}

const operatorOver = {
    name: 'over',
    label: 'Over',
    parent: ['datetime'],
    component: 'datetime_4',
}

const filters = reactive({
    assignees: [],
    taskType: [],
    company: [],
    status: [],
    priority: [],
    dueDatePreset: '',
    dueDateFrom: '',
    dueDateTo: '',
})

const hasActiveFilters = computed(() => activeFilterCount.value > 0)

const activeFilterCount = computed(() => {
    let count = 0

    if (filters.assignees?.length) count++
    if (filters.taskType?.length) count++
    if (filters.company?.length) count++
    if (filters.status?.length) count++
    if (filters.priority?.length) count++
    if (filters.dueDatePreset) count++

    return count
})

const onDueDatePresetChange = () => {
    if (filters.dueDatePreset !== 'custom') {
        filters.dueDateFrom = ''
        filters.dueDateTo = ''
    }
}

const makeFilter = (columnObj, operatorObj, query_1, query_2 = null) => ({
    column: JSON.stringify(columnObj),
    columnObj,
    operator: JSON.stringify(operatorObj),
    operatorObj,
    query_1,
    query_2,
    placeholder: columnObj.placeholder || '',
})

const joinValues = (items) => items.map((item) => item.id).join(',,')

const getWeekBounds = () => {
    const now = new Date()
    const day = now.getDay()
    const diffToMonday = day === 0 ? -6 : 1 - day

    const monday = new Date(now)
    monday.setDate(now.getDate() + diffToMonday)

    const sunday = new Date(monday)
    sunday.setDate(monday.getDate() + 6)

    const format = (date) => date.toISOString().slice(0, 10)

    return {
        from: format(monday),
        to: format(sunday),
    }
}

const buildDueDateFilter = () => {
    const columnObj = {
        name: 'expected_end_date',
        title: 'Due Date',
        type: 'datetime',
        placeholder: 'Select due date',
    }

    switch (filters.dueDatePreset) {
        case 'overdue':
            return makeFilter(columnObj, operatorOver, 0, 'days')
        case 'today':
            return makeFilter(columnObj, operatorInPeriod, 'today')
        case 'this_week': {
            const { from, to } = getWeekBounds()
            return makeFilter(columnObj, operatorBetweenDate, from, to)
        }
        case 'this_month':
            return makeFilter(columnObj, operatorInPeriod, 'this_month')
        case 'custom':
            if (filters.dueDateFrom && filters.dueDateTo) {
                return makeFilter(columnObj, operatorBetweenDate, filters.dueDateFrom, filters.dueDateTo)
            }
            if (filters.dueDateFrom) {
                return makeFilter(columnObj, operatorBetweenDate, filters.dueDateFrom, filters.dueDateFrom)
            }
            return null
        default:
            return null
    }
}

const buildQuickFilters = () => {
    const quickFilters = []

    if (filters.assignees?.length) {
        quickFilters.push(makeFilter(
            {
                name: 'assignees.id',
                title: 'Assigned To',
                type: 'lookup_only',
                resource: 'users',
                column: 'name',
                placeholder: 'Select user',
            },
            operatorIncludes,
            joinValues(filters.assignees),
        ))
    }

    if (filters.taskType?.length) {
        quickFilters.push(makeFilter(
            {
                name: 'task_type_id',
                title: 'Task Type',
                type: 'lookup_only',
                resource: 'task-types',
                column: 'name',
                placeholder: 'Select task type',
            },
            operatorIncludes,
            joinValues(filters.taskType),
        ))
    }

    if (filters.company?.length) {
        quickFilters.push(makeFilter(
            {
                name: 'company_id',
                title: 'Company',
                type: 'lookup_only',
                resource: 'companies',
                column: 'name',
                placeholder: 'Select company',
            },
            operatorIncludes,
            joinValues(filters.company),
        ))
    }

    if (filters.status?.length) {
        quickFilters.push(makeFilter(
            {
                name: 'status',
                title: 'Status',
                type: 'dropdown',
                placeholder: 'Select status',
            },
            operatorIncludes,
            joinValues(filters.status),
        ))
    }

    if (filters.priority?.length) {
        quickFilters.push(makeFilter(
            {
                name: 'priority',
                title: 'Priority',
                type: 'dropdown',
                placeholder: 'Select priority',
            },
            operatorIncludes,
            joinValues(filters.priority),
        ))
    }

    const dueDateFilter = buildDueDateFilter()
    if (dueDateFilter) {
        quickFilters.push(dueDateFilter)
    }

    return quickFilters
}

const applyFilters = () => {
    if (filters.dueDatePreset === 'custom' && !filters.dueDateFrom && !filters.dueDateTo) {
        message.error('Please select a due date range.')
        return
    }

    emit('apply', {
        filters: buildQuickFilters(),
        columns: QUICK_FILTER_COLUMNS,
    })
}

const clearFilters = () => {
    filters.assignees = []
    filters.taskType = []
    filters.company = []
    filters.status = []
    filters.priority = []
    filters.dueDatePreset = ''
    filters.dueDateFrom = ''
    filters.dueDateTo = ''
    emit('clear', { columns: QUICK_FILTER_COLUMNS })
}

defineExpose({
    clearFilters,
    QUICK_FILTER_COLUMNS,
})
</script>

<style scoped>
.filterable-select {
    padding: 0.375rem 0.75rem;
    font-size: 0.875rem;
    line-height: 1.25rem;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    background-color: #ffffff;
    color: #374151;
    outline: none;
    box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
    transition: all 0.15s ease-in-out;
}

.filterable-select:focus {
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-primary) 15%, transparent);
}

.dark .filterable-select {
    background-color: #1f2937;
    border-color: #374151;
    color: #e5e7eb;
}
</style>
