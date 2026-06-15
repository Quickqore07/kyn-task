import axios from 'axios'

const api = axios.create({
    baseURL: import.meta.env.VITE_API_URL || '/api',
    timeout: 30000,
    headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
    withCredentials: true,
})

api.interceptors.request.use((config) => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')

    if (csrfToken && config.headers) {
        config.headers['X-CSRF-TOKEN'] = csrfToken
    }

    return config
})

export default api

export const apiGet = (url, config = {}) => api.get(url, config)

export const apiPost = (url, data = {}, config = {}) => api.post(url, data, config)

export const apiPut = (url, data = {}, config = {}) => api.put(url, data, config)

export const apiPatch = (url, data = {}, config = {}) => api.patch(url, data, config)

export const apiDelete = (url, config = {}) => api.delete(url, config)

export async function useRequest(method, url, payload = null, config = {}) {
    switch (method) {
        case 'get':
            return (await api.get(url, config)).data
        case 'post':
            return (await api.post(url, payload, config)).data
        case 'put':
            return (await api.put(url, payload, config)).data
        case 'patch':
            return (await api.patch(url, payload, config)).data
        case 'delete':
            return (await api.delete(url, config)).data
        default:
            throw new Error(`Unsupported method: ${method}`)
    }
}
