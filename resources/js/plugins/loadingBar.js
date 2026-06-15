const loadingBar = {
    start() {},
    finish() {},
}

export default {
    install(app) {
        app.config.globalProperties.$bar = loadingBar
        app.provide('loadingBar', loadingBar)
    },
}
