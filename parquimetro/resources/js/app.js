
import { createApp } from 'vue';
import App from './App.vue';
import ClientesVehiculos from './ClientesVehiculos.vue';
import Maestros from './Maestros.vue';
import Movimientos from './Movimientos.vue';
import Pagos from './Pagos.vue';

const path = window.location.pathname;
const page = path.startsWith('/maestros')
    ? Maestros
    : path.startsWith('/clientes-vehiculos')
        ? ClientesVehiculos
        : path.startsWith('/movimientos')
            ? Movimientos
            : path.startsWith('/pagos')
                ? Pagos
                : App;

createApp(page).mount('#app');