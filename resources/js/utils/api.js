const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

async function request(url, options = {}) {
    const response = await fetch(url, {
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            ...(options.headers ?? {}),
        },
        credentials: 'same-origin',
        ...options,
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const error = new Error(data.message ?? 'Request failed.');
        error.status = response.status;
        error.errors = data.errors ?? {};
        throw error;
    }

    return data;
}

export const api = {
    get: (url) => request(url),
    post: (url, body) => request(url, { method: 'POST', body: JSON.stringify(body) }),
    put: (url, body) => request(url, { method: 'PUT', body: JSON.stringify(body) }),
    delete: (url) => request(url, { method: 'DELETE' }),
};

export function can(permissions, module, action) {
    if (permissions.includes('*')) {
        return true;
    }

    const modulePermission = permissions.find((item) => item.name === module);

    return Boolean(modulePermission?.actions?.[action]);
}

export function mergePermissions(stored, schema) {
    if (!stored?.length) {
        return schema.map((module) => ({
            name: module.name,
            actions: { ...module.actions },
        }));
    }

    if (stored.includes('*')) {
        return schema.map((module) => ({
            name: module.name,
            actions: Object.fromEntries(Object.keys(module.actions).map((action) => [action, 1])),
        }));
    }

    return schema.map((module) => {
        const storedModule = stored.find((item) => item.name === module.name);

        if (!storedModule) {
            return {
                name: module.name,
                actions: { ...module.actions },
            };
        }

        return {
            name: module.name,
            actions: Object.fromEntries(
                Object.keys(module.actions).map((action) => [
                    action,
                    Number(storedModule.actions?.[action] ?? 0),
                ]),
            ),
        };
    });
}

export function permissionsToPayload(permissions) {
    return permissions.reduce((payload, module) => {
        payload[module.name] = Object.fromEntries(
            Object.entries(module.actions).map(([action, value]) => [action, Number(value) === 1]),
        );

        return payload;
    }, {});
}
