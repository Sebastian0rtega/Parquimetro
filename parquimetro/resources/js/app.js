
import { createApp } from 'vue';
import App from './App.vue';
import ClientesVehiculos from './ClientesVehiculos.vue';
import Maestros from './Maestros.vue';
import Movimientos from './Movimientos.vue';

const path = window.location.pathname;
const page = path.startsWith('/maestros')
    ? Maestros
    : path.startsWith('/clientes-vehiculos')
        ? ClientesVehiculos
        : path.startsWith('/movimientos')
            ? Movimientos
            : App;

createApp(page).mount('#app');