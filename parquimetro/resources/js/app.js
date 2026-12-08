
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

const app = createApp(page);
const validationHandlers = new WeakMap();

app.directive('bootstrap-validation', {
    mounted(form) {
        form.classList.add('needs-validation');
        form.noValidate = true;

        for (const control of form.querySelectorAll('input, select, textarea')) {
            control.classList.add(control.tagName === 'SELECT' ? 'form-select' : 'form-control');
        }

        const validate = (event) => {
            form.classList.add('was-validated');

            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        };

        validationHandlers.set(form, validate);
        form.addEventListener('submit', validate, true);
    },
    unmounted(form) {
        const validate = validationHandlers.get(form);

        if (validate) {
            form.removeEventListener('submit', validate, true);
            validationHandlers.delete(form);
        }
    },
});

app.mount('#app');