<script setup>
import { computed, onMounted, reactive, ref } from 'vue';

const loading = ref(true);
const message = ref('');
const messageIsError = ref(false);
const fieldErrors = ref({});
const movimientos = ref([]);
const opciones = reactive({
    vehiculos: [],
    estacionamientos: [],
    parquimetros: [],
    operadores: [],
});
const form = reactive({
    vehiculo_id: '',
    estacionamiento_id: '',
    parquimetro_id: '',
    operador_id: '',
});

const csrfMeta = document.querySelector('meta[name="csrf-token"]');
const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';
const espacioSeleccionado = computed(() =>
    opciones.estacionamientos.find((item) => item.id === form.estacionamiento_id)
);
const parquimetrosDisponibles = computed(() => {
    if (!espacioSeleccionado.value) {
        return opciones.parquimetros;
    }

    return opciones.parquimetros.filter(
        (item) => item.ubicacion_id === espacioSeleccionado.value.ubicacion_id
    );
});
const puedeIniciar = computed(() =>
    opciones.vehiculos.length > 0
    && opciones.estacionamientos.length > 0
    && opciones.parquimetros.length > 0
    && opciones.operadores.length > 0
);

async function request(url, method = 'GET', data = null) {
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: data ? JSON.stringify(data) : undefined,
    });
    const result = await response.json();

    if (!response.ok) {
        const error = new Error(result.message || 'No se pudo completar la operación.');
        error.status = response.status;
        error.errors = result.errors || {};
        throw error;
    }

    return result;
}

function showError(error) {
    message.value = error.status === 422 ? 'Revisa los datos del movimiento.' : error.message;
    messageIsError.value = true;
    fieldErrors.value = error.errors || {};
}

async function loadData() {
    try {
        const [movementData, choices] = await Promise.all([
            request('/movimientos/datos'),
            request('/movimientos/opciones'),
        ]);
        movimientos.value = movementData;
        opciones.vehiculos = choices.vehiculos;
        opciones.estacionamientos = choices.estacionamientos;
        opciones.parquimetros = choices.parquimetros;
        opciones.operadores = choices.operadores;
    } catch (error) {
        showError(error);
    } finally {
        loading.value = false;
    }
}

function resetForm() {
    form.vehiculo_id = '';
    form.estacionamiento_id = '';
    form.parquimetro_id = '';
    form.operador_id = '';
    fieldErrors.value = {};
}

async function startMovement() {
    message.value = '';
    fieldErrors.value = {};

    try {
        await request('/movimientos', 'POST', { ...form });
        resetForm();
        message.value = 'Movimiento iniciado.';
        messageIsError.value = false;
        await loadData();
    } catch (error) {
        showError(error);
    }
}

async function closeMovement(movement) {
    message.value = '';

    try {
        await request(`/movimientos/${movement.id}/cerrar`, 'PATCH', {});
        message.value = 'Movimiento cerrado y espacio liberado.';
        messageIsError.value = false;
        await loadData();
    } catch (error) {
        showError(error);
    }
}

function formatDateTime(value) {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-CL', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(value));
}

function formatMoney(value) {
    return value === null ? 'Pendiente al cierre' : `$${new Intl.NumberFormat('es-CL').format(value)}`;
}

function locationLabel(location) {
    if (!location) {
        return 'Sin ubicación';
    }

    return location.sector ? `${location.nombre} (${location.sector.nombre})` : location.nombre;
}

onMounted(loadData);
</script>

<template>
    <main class="catalog-page">
        <nav class="catalog-links" aria-label="Secciones">
            <a href="/dashboard">Dashboard</a>
            <a href="/operadores">Operadores</a>
            <a href="/maestros">Maestros</a>
            <a href="/clientes-vehiculos">Clientes y vehículos</a>
            <a href="/movimientos" aria-current="page">Movimientos</a>
            <a href="/pagos">Pagos</a>
            <a href="/historial-movimientos">Historial</a>
            <a href="/informes-recaudacion">Informes</a>
        </nav>

        <h1>Registro de movimientos</h1>
        <p>Inicia la estadía de un vehículo y ciérrala al salir.</p>
        <p>El cobro usa la tarifa por minuto guardada al ingreso y cuenta minutos completos, sin redondear hacia arriba.</p>

        <p v-if="message" :class="messageIsError ? 'error' : 'success'" role="status">
            {{ message }}
        </p>

        <section>
            <h2>Iniciar movimiento</h2>
            <p v-if="loading">Cargando opciones...</p>
            <p v-else-if="!puedeIniciar">Para iniciar un movimiento deben existir vehículos, espacios disponibles, parquímetros y operadores activos.</p>

            <form
                v-else
                class="catalog-form"
                v-bootstrap-validation
                @submit.prevent="startMovement"
            >
                <label for="movimiento-vehiculo">Vehículo</label>
                <select id="movimiento-vehiculo" v-model.number="form.vehiculo_id" required>
                    <option value="" disabled>Selecciona un vehículo</option>
                    <option v-for="vehiculo in opciones.vehiculos" :key="vehiculo.id" :value="vehiculo.id">
                        {{ vehiculo.patente }} — {{ vehiculo.cliente?.nombre || 'Sin cliente' }}
                    </option>
                </select>
                <div class="invalid-feedback">Selecciona un vehículo.</div>
                <small v-if="fieldErrors.vehiculo_id" class="error">{{ fieldErrors.vehiculo_id[0] }}</small>

                <label for="movimiento-espacio">Espacio disponible</label>
                <select
                    id="movimiento-espacio"
                    v-model.number="form.estacionamiento_id"
                    required
                    @change="form.parquimetro_id = ''"
                >
                    <option value="" disabled>Selecciona un espacio</option>
                    <option v-for="espacio in opciones.estacionamientos" :key="espacio.id" :value="espacio.id">
                        {{ espacio.codigo_espacio }} — {{ locationLabel(espacio.ubicacion) }}
                    </option>
                </select>
                <div class="invalid-feedback">Selecciona un espacio disponible.</div>
                <small v-if="fieldErrors.estacionamiento_id" class="error">{{ fieldErrors.estacionamiento_id[0] }}</small>

                <label for="movimiento-parquimetro">Parquímetro</label>
                <select id="movimiento-parquimetro" v-model.number="form.parquimetro_id" required>
                    <option value="" disabled>Selecciona un parquímetro</option>
                    <option v-for="parquimetro in parquimetrosDisponibles" :key="parquimetro.id" :value="parquimetro.id">
                        {{ parquimetro.codigo }}
                    </option>
                </select>
                <div class="invalid-feedback">Selecciona un parquímetro disponible.</div>
                <small v-if="espacioSeleccionado && parquimetrosDisponibles.length === 0" class="error">
                    No hay parquímetros disponibles en esta ubicación.
                </small>
                <small v-if="fieldErrors.parquimetro_id" class="error">{{ fieldErrors.parquimetro_id[0] }}</small>

                <label for="movimiento-operador">Operador</label>
                <select id="movimiento-operador" v-model.number="form.operador_id" required>
                    <option value="" disabled>Selecciona un operador</option>
                    <option v-for="operador in opciones.operadores" :key="operador.id" :value="operador.id">
                        {{ operador.nombre }} — {{ operador.Rut }}
                    </option>
                </select>
                <div class="invalid-feedback">Selecciona un operador.</div>
                <small v-if="fieldErrors.operador_id" class="error">{{ fieldErrors.operador_id[0] }}</small>

                <button type="submit" :disabled="parquimetrosDisponibles.length === 0">Registrar ingreso</button>
            </form>
        </section>

        <section>
            <h2>Movimientos registrados</h2>
            <p v-if="loading">Cargando movimientos...</p>
            <p v-else-if="movimientos.length === 0">No hay movimientos registrados.</p>
            <table v-else>
                <thead>
                    <tr>
                        <th>Patente</th>
                        <th>Espacio</th>
                        <th>Ubicación</th>
                        <th>Operador</th>
                        <th>Ingreso</th>
                        <th>Salida</th>
                        <th>Tarifa/min</th>
                        <th>Minutos</th>
                        <th>Monto</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="movement in movimientos" :key="movement.id">
                        <td>{{ movement.vehiculo?.patente || 'Sin vehículo' }}</td>
                        <td>{{ movement.estacionamiento?.codigo_espacio || 'Sin espacio' }}</td>
                        <td>{{ locationLabel(movement.estacionamiento?.ubicacion) }}</td>
                        <td>{{ movement.operador?.nombre || 'Sin operador' }}</td>
                        <td>{{ formatDateTime(movement.fecha_hora_ingreso) }}</td>
                        <td>{{ formatDateTime(movement.fecha_hora_salida) }}</td>
                        <td>{{ formatMoney(movement.tarifa_aplicada) }}</td>
                        <td>{{ movement.minutos_totales ?? 'En curso' }}</td>
                        <td>{{ formatMoney(movement.monto_calculado) }}</td>
                        <td>
                            <button
                                v-if="!movement.fecha_hora_salida"
                                type="button"
                                @click="closeMovement(movement)"
                            >
                                Registrar salida
                            </button>
                            <span v-else>Cerrado</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </main>
</template>
