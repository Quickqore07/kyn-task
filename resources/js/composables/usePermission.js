/**
 * Permission Composable
 * Provides permission checking functionality throughout the app
 */

import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'

const ADMIN_ACTIONS = ['index', 'create', 'update', 'delete', 'show', 'change-status', 'comment']

export function usePermission() {
    const authStore = useAuthStore()

    const permissions = computed(() => authStore.permissions)

    const isAdmin = computed(() => authStore.isAdmin)

    const can = (resource, action) => {
        if (isAdmin.value) {
            return true
        }

        const permission = permissions.value.find((item) => item.name === resource)

        if (!permission) {
            return false
        }

        return Number(permission.actions?.[action]) === 1
    }

    const canAccess = (resource) => {
        if (isAdmin.value) {
            return true
        }

        const permission = permissions.value.find((item) => item.name === resource)

        if (!permission) {
            return false
        }

        return Object.values(permission.actions ?? {}).some((value) => Number(value) === 1)
    }

    const canAll = (resource, actions) => actions.every((action) => can(resource, action))

    const canAny = (resource, actions) => actions.some((action) => can(resource, action))

    const getAllowedActions = (resource) => {
        if (isAdmin.value) {
            return ADMIN_ACTIONS
        }

        const permission = permissions.value.find((item) => item.name === resource)

        if (!permission) {
            return []
        }

        return Object.entries(permission.actions || {})
            .filter(([, value]) => Number(value) === 1)
            .map(([action]) => action)
    }

    return {
        permissions,
        isAdmin,
        can,
        canAccess,
        canAll,
        canAny,
        getAllowedActions,
    }
}

export const vPermission = {
    mounted(el, binding) {
        const { can } = usePermission()
        const value = binding.value

        let hasPermission = false

        if (typeof value === 'string') {
            const [resource, action] = value.split('.')
            hasPermission = can(resource, action)
        } else if (Array.isArray(value)) {
            const [resource, action] = value
            hasPermission = can(resource, action)
        }

        if (!hasPermission) {
            el.style.display = 'none'
        }
    },
}
