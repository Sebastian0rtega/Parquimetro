
import { createApp } from 'vue';
import App from './App.vue';
import ClientesVehiculos from './ClientesVehiculos.vue';
import Dashboard from './Dashboard.vue';
import HistorialMovimientos from './HistorialMovimientos.vue';
import InformesRecaudacion from './InformesRecaudacion.vue';
import Maestros from './Maestros.vue';
import Movimientos from './Movimientos.vue';
import Pagos from './Pagos.vue';

const path = window.location.pathname;
const page = path.startsWith('/maestros')
    ? Maestros
    : path.startsWith('/dashboard')
        ? Dashboard
        : path.startsWith('/historial-movimientos')
            ? HistorialMovimientos
            : path.startsWith('/informes-recaudacion')
                ? InformesRecaudacion
                : path.startsWith('/clientes-vehiculos')
                    ? ClientesVehiculos
                    : path.startsWith('/movimientos')
                        ? Movimientos
                        : path.startsWith('/pagos')
                            ? Pagos
                            : App;

createApp(page).mount('#app');