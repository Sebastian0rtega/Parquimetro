
import { createApp } from 'vue';
import App from './App.vue';
import ClientesVehiculos from './ClientesVehiculos.vue';
import Maestros from './Maestros.vue';

const path = window.location.pathname;
const page = path.startsWith('/maestros')
    ? Maestros
    : path.startsWith('/clientes-vehiculos')
        ? ClientesVehiculos
        : App;

createApp(page).mount('#app');