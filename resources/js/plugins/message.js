const messageService = {
    success(message) {
        console.info(message)
    },
    error(message) {
        console.error(message)
    },
    warning(message) {
        console.warn(message)
    },
    info(message) {
        console.info(message)
    },
}

export default {
    install(app) {
        app.config.globalProperties.$message = messageService
        app.provide('message', messageService)
    },
}

export { messageService }
