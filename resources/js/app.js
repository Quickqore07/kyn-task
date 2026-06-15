import '../css/app.css';

import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import axiosPlugin from './plugins/axios';
import messagePlugin from './plugins/message';
import loadingBarPlugin from './plugins/loadingBar';

const pinia = createPinia();
const app = createApp(App);

app.use(pinia);
app.use(axiosPlugin);
app.use(messagePlugin);
app.use(loadingBarPlugin);
app.use(router).mount('#app');
