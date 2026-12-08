
import { createApp } from 'vue';
import App from './App.vue';
import Maestros from './Maestros.vue';

const page = window.location.pathname.startsWith('/maestros') ? Maestros : App;

createApp(page).mount('#app');