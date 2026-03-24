import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { useAuthStore } from './stores/auth';

// Add Bootstrap imports
import 'bootstrap/dist/css/bootstrap.css';
import 'bootstrap-vue-next/dist/bootstrap-vue-next.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import 'sweetalert2/dist/sweetalert2.min.css';
import './assets/main.scss';

import { createBootstrap } from 'bootstrap-vue-next';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);
app.use(createBootstrap());

const authStore = useAuthStore(pinia);
void authStore.hydrateFromApi();

app.mount('#app');
