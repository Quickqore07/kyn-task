<script setup>
const props = defineProps({
    modelValue: {
        type: Array,
        required: true,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const actionLabels = {
    index: 'List',
    create: 'Create',
    show: 'View',
    update: 'Edit',
    delete: 'Delete',
};

function toggle(moduleName, action) {
    if (props.disabled) {
        return;
    }

    const updated = props.modelValue.map((module) => {
        if (module.name !== moduleName) {
            return module;
        }

        return {
            ...module,
            actions: {
                ...module.actions,
                [action]: module.actions[action] ? 0 : 1,
            },
        };
    });

    emit('update:modelValue', updated);
}

function isChecked(moduleName, action) {
    const module = props.modelValue.find((item) => item.name === moduleName);

    return Number(module?.actions?.[action]) === 1;
}
</script>

<template>
    <div class="space-y-4">
        <div
            v-for="module in modelValue"
            :key="module.name"
            class="rounded-xl border border-gray-200 bg-gray-50 p-4"
        >
            <h3 class="text-sm font-semibold capitalize text-gray-900">{{ module.name }}</h3>

            <div class="mt-3 flex flex-wrap gap-4">
                <label
                    v-for="(value, action) in module.actions"
                    :key="action"
                    class="inline-flex items-center gap-2 text-sm text-gray-700"
                >
                    <input
                        type="checkbox"
                        class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                        :checked="isChecked(module.name, action)"
                        :disabled="disabled"
                        @change="toggle(module.name, action)"
                    >
                    <span>{{ actionLabels[action] ?? action }}</span>
                </label>
            </div>
        </div>
    </div>
</template>
