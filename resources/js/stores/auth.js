/**
 * Auth Store (Pinia)
 * Manages user authentication state and permissions
 */

import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { apiGet } from '@/services/api'

function buildUserFromFlow() {
    const flow = window.FLOW ?? {}

    if (!flow.user) {
        return null
    }

    return {
        id: flow.user.id ?? null,
        name: flow.user.name ?? '',
        username: flow.user.username ?? '',
        email: flow.user.email ?? '',
        role: {
            name: flow.user.role?.name ?? null,
            permissions: flow.user.role?.permissions ?? [],
        },
    }
}

export const useAuthStore = defineStore('auth', () => {
    const user = ref(buildUserFromFlow())
    const loading = ref(false)
    const error = ref(null)

    const isAuthenticated = computed(() => user.value !== null)
    const userRole = computed(() => user.value?.role ?? null)
    const permissions = computed(() => user.value?.role?.permissions ?? [])

    const isAdmin = computed(() => {
        const roleName = user.value?.role?.name?.toLowerCase()

        return roleName === 'admin' || roleName === 'super admin'
    })

    async function fetchUser() {
        loading.value = true
        error.value = null

        try {
            const response = await apiGet('/me')

            if (response.data?.success && response.data?.user) {
                user.value = response.data.user

                if (response.data.user.id) {
                    localStorage.setItem('user', String(response.data.user.id))
                }
            } else {
                user.value = buildUserFromFlow()
            }
        } catch (err) {
            error.value = err.response?.data?.message || err.message || 'Failed to fetch user'

            if (err.response?.status === 401 || err.response?.status === 403) {
                user.value = null
            } else {
                user.value = buildUserFromFlow()
            }
        } finally {
            loading.value = false
        }
    }

    function clearUser() {
        user.value = null
        error.value = null
        localStorage.removeItem('user')
    }

    function setUser(userData) {
        user.value = userData
    }

    return {
        user,
        loading,
        error,
        isAuthenticated,
        userRole,
        permissions,
        isAdmin,
        fetchUser,
        clearUser,
        setUser,
    }
})
