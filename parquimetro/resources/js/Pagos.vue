<script setup>
import { onMounted, reactive, ref } from 'vue';

const loading = ref(true);
const savingMovementId = ref(null);
const message = ref('');
const messageIsError = ref(false);
const movimientos = ref([]);
const formasPago = reactive({});

const csrfMeta = document.querySelector('meta[name="csrf-token"]');
const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';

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
    message.value = error.status === 422 ? 'Revisa el pago seleccionado.' : error.message;
    messageIsError.value = true;
}

async function loadMovements() {
    try {
        movimientos.value = await request('/pagos/datos');
        for (const movement of movimientos.value) {
            if (formasPago[movement.id] === undefined) {
                formasPago[movement.id] = 'efectivo';
            }
        }
    } catch (error) {
        showError(error);
    } finally {
        loading.value = false;
    }
}

async function registerPayment(movement) {
    message.value = '';
    savingMovementId.value = movement.id;

    try {
        await request('/pagos', 'POST', {
            movimiento_id: movement.id,
            forma_pago: formasPago[movement.id],
        });
        message.value = 'Pago completo registrado.';
        messageIsError.value = false;
        await loadMovements();
    } catch (error) {
        showError(error);
    } finally {
        savingMovementId.value = null;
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

function formatDate(value) {
    if (!value) {
        return '—';
    }

    const [year, month, day] = value.slice(0, 10).split('-').map(Number);
    return new Intl.DateTimeFormat('es-CL').format(new Date(year, month - 1, day));
}

function formatMoney(value) {
    return `$${new Intl.NumberFormat('es-CL').format(value || 0)}`;
}

function locationLabel(location) {
    if (!location) {
        return 'Sin ubicación';
    }

    return location.sector ? `${location.nombre} (${location.sector.nombre})` : location.nombre;
}

onMounted(loadMovements);
</script>

<template>
    <main class="catalog-page">
        <nav class="catalog-links" aria-label="Secciones">
            <a href="/dashboard">Dashboard</a>
            <a href="/operadores">Operadores</a>
            <a href="/maestros">Maestros</a>
            <a href="/clientes-vehiculos">Clientes y vehículos</a>
            <a href="/movimientos">Movimientos</a>
            <a href="/pagos" aria-current="page">Pagos</a>
            <a href="/historial-movimientos">Historial</a>
            <a href="/informes-recaudacion">Informes</a>
        </nav>

        <h1>Registro de pagos</h1>
        <p>Al registrar el pago, se cierra el movimiento abierto y se calcula el monto por minutos completos.</p>

        <p v-if="message" :class="messageIsError ? 'error' : 'success'" role="status">
            {{ message }}
        </p>

        <section>
            <h2>Movimientos y pagos</h2>
            <p v-if="loading">Cargando movimientos...</p>
            <p v-else-if="movimientos.length === 0">No hay movimientos cerrados para mostrar.</p>
            <table v-else>
                <thead>
                    <tr>
                        <th>Patente</th>
                        <th>Espacio</th>
                        <th>Ubicación</th>
                        <th>Salida</th>
                        <th>Operador</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th>Forma de pago</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="movement in movimientos" :key="movement.id">
                        <td>{{ movement.vehiculo?.patente || 'Sin vehículo' }}</td>
                        <td>{{ movement.estacionamiento?.codigo_espacio || 'Sin espacio' }}</td>
                        <td>{{ locationLabel(movement.estacionamiento?.ubicacion) }}</td>
                        <td>{{ movement.fecha_hora_salida ? formatDateTime(movement.fecha_hora_salida) : 'Se cierra al pagar' }}</td>
                        <td>{{ movement.operador?.nombre || 'Sin operador' }}</td>
                        <td>{{ movement.monto_calculado === null ? 'Se calcula al pagar' : formatMoney(movement.monto_calculado) }}</td>
                        <td>{{ movement.pago?.estado || (movement.fecha_hora_salida ? 'sin pagar' : 'En curso') }}</td>
                        <td>{{ movement.pago?.forma_pago || '—' }}</td>
                        <td>
                            <form
                                v-if="!movement.pago"
                                class="payment-form"
                                v-bootstrap-validation
                                @submit.prevent="registerPayment(movement)"
                            >
                                <select
                                    v-model="formasPago[movement.id]"
                                    :aria-label="`Forma de pago para ${movement.vehiculo?.patente || 'movimiento'}`"
                                    required
                                >
                                    <option value="efectivo">Efectivo</option>
                                    <option value="debito">Débito</option>
                                    <option value="credito">Crédito</option>
                                </select>
                                <div class="invalid-feedback">Selecciona una forma de pago.</div>
                                <button type="submit" :disabled="savingMovementId === movement.id">
                                    {{ savingMovementId === movement.id ? 'Guardando...' : (movement.fecha_hora_salida ? 'Registrar pago' : 'Cerrar y pagar') }}
                                </button>
                            </form>
                            <span v-else>{{ formatDate(movement.pago.fecha_pago) }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </main>
</template>
