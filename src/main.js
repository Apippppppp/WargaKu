import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import './assets/css/main.css';
import { onUnauthorized } from './lib/api';
import { useAuthStore } from './stores/auth';
import { useDataStore } from './stores/data';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);
app.mount('#app');

// Sesi habis di tengah pemakaian (HTTP 401): bersihkan state lalu kembali ke halaman login.
onUnauthorized(() => {
  const auth = useAuthStore();
  if (!auth.currentUser) return;
  auth.currentUser = null;
  useDataStore().reset();
  router.push('/login');
});