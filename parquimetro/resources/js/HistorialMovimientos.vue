<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';

function localDateInput() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

const today = localDateInput();
const filters = reactive({
    desde: today,
    hasta: today,
    patente: '',
    sector_id: '',
    ubicacion_id: '',
    operador_id: '',
});
const options = ref({ sectores: [], operadores: [] });
const movimientos = ref([]);
const loading = ref(false);
const message = ref('');

const ubicaciones = computed(() => {
    const sectors = filters.sector_id
        ? options.value.sectores.filter((sector) => String(sector.id) === filters.sector_id)
        : options.value.sectores;

    return sectors.flatMap((sector) => sector.ubicaciones || []);
});

watch(() => filters.sector_id, () => {
    filters.ubicacion_id = '';
});

async function request(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    const result = await response.json();

    if (!response.ok) {
        throw new Error(result.message || 'No se pudo cargar el historial.');
    }

    return result;
}

async function loadOptions() {
    options.value = await request('/historial-movimientos/opciones');
}

async function loadMovimientos() {
    loading.value = true;
    message.value = '';

    try {
        const query = new URLSearchParams();
        for (const [key, value] of Object.entries(filters)) {
            if (value) {
                query.set(key, value);
            }
        }

        movimientos.value = await request(`/historial-movimientos/datos?${query}`);
    } catch (error) {
        message.value = error.message;
    } finally {
        loading.value = false;
    }
}

function formatDate(value) {
    if (!value) {
        return '—';
    }

    const [year, month, day] = value.slice(0, 10).split('-').map(Number);
    return new Intl.DateTimeFormat('es-CL').format(new Date(year, month - 1, day));
}

function formatTime(value) {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-CL', {
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).format(new Date(value));
}

function formatMoney(value) {
    if (value === null || value === undefined) {
        return '—';
    }

    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        maximumFractionDigits: 0,
    }).format(value);
}

function formatPaymentMethod(value) {
    const methods = { efectivo: 'Efectivo', debito: 'Débito', credito: 'Crédito' };
    return methods[value] || '—';
}

function locationName(movement) {
    return movement.estacionamiento?.ubicacion?.nombre || 'Sin ubicación';
}

function sectorName(movement) {
    return movement.estacionamiento?.ubicacion?.sector?.nombre || 'Sin sector';
}

function operatorName(movement) {
    return movement.operador?.nombre || 'Sin operador';
}

function csvCell(value) {
    const text = String(value ?? '');
    const safeText = /^[\t\r\n ]*[=+\-@]/.test(text) ? `'${text}` : text;

    return `"${safeText.replace(/"/g, '""')}"`;
}

function exportCsv() {
    const headers = [
        'Fecha',
        'Sector',
        'Ubicación',
        'Operador ingreso',
        'Operador pago',
        'Patente',
        'Ingreso',
        'Salida',
        'Monto',
        'Forma pago',
        'Tiempo (min)',
    ];
    const rows = movimientos.value.map((movement) => {
        const operator = operatorName(movement);
        const entry = movement.fecha_hora_ingreso;
        const exit = movement.fecha_hora_salida;

        return [
            formatDate(entry),
            sectorName(movement),
            locationName(movement),
            operator,
            operator,
            movement.vehiculo?.patente || 'Sin patente',
            formatTime(entry),
            formatTime(exit),
            movement.monto_calculado === null ? '' : movement.monto_calculado,
            formatPaymentMethod(movement.pago?.forma_pago),
            movement.tiempo_minutos,
        ];
    });
    const csv = [headers, ...rows]
        .map((row) => row.map(csvCell).join(';'))
        .join('\r\n');
    const blob = new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `historial-movimientos-${filters.desde}-a-${filters.hasta}.csv`;
    link.click();
    URL.revokeObjectURL(url);
}

onMounted(async () => {
    try {
        await loadOptions();
        await loadMovimientos();
    } catch (error) {
        message.value = error.message;
    }
});
</script>

<template>
    <main class="catalog-page history-page">
        <nav class="catalog-links" aria-label="Secciones">
            <a href="/dashboard">Dashboard</a>
            <a href="/operadores">Operadores</a>
            <a href="/maestros">Maestros</a>
            <a href="/clientes-vehiculos">Clientes y vehículos</a>
            <a href="/movimientos">Movimientos</a>
            <a href="/pagos">Pagos</a>
            <a href="/historial-movimientos" aria-current="page">Historial</a>
            <a href="/informes-recaudacion">Informes</a>
        </nav>

        <p class="history-breadcrumb">Informes / Movimientos del día</p>
        <h1>Historial de movimientos</h1>

        <form class="history-filters" v-bootstrap-validation @submit.prevent="loadMovimientos">
            <div>
                <label for="history-from">Desde</label>
                <input
                    id="history-from"
                    v-model="filters.desde"
                    type="date"
                    :required="Boolean(filters.hasta)"
                    :max="filters.hasta || undefined"
                >
                <div class="invalid-feedback">Completa la fecha desde y no debe superar la fecha hasta.</div>
            </div>
            <div>
                <label for="history-to">Hasta</label>
                <input
                    id="history-to"
                    v-model="filters.hasta"
                    type="date"
                    :required="Boolean(filters.desde)"
                    :min="filters.desde || undefined"
                >
                <div class="invalid-feedback">Completa la fecha hasta y no debe ser anterior a la fecha desde.</div>
            </div>
            <div>
                <label for="history-plate">Patente</label>
                <input id="history-plate" v-model.trim="filters.patente" type="search" maxlength="20">
            </div>
            <div>
                <label for="history-sector">Sector</label>
                <select id="history-sector" v-model="filters.sector_id">
                    <option value="">Todos</option>
                    <option v-for="sector in options.sectores" :key="sector.id" :value="String(sector.id)">
                        {{ sector.nombre || `Sector ${sector.id}` }}
                    </option>
                </select>
            </div>
            <div>
                <label for="history-location">Ubicación</label>
                <select id="history-location" v-model="filters.ubicacion_id">
                    <option value="">Todas</option>
                    <option v-for="location in ubicaciones" :key="location.id" :value="String(location.id)">
                        {{ location.nombre }}
                    </option>
                </select>
            </div>
            <div>
                <label for="history-operator">Operador pago</label>
                <select id="history-operator" v-model="filters.operador_id">
                    <option value="">Todos</option>
                    <option v-for="operator in options.operadores" :key="operator.id" :value="String(operator.id)">
                        {{ operator.nombre }}
                    </option>
                </select>
            </div>
            <button type="submit" :disabled="loading">{{ loading ? 'Buscando...' : 'Buscar' }}</button>
            <button type="button" class="history-export" :disabled="movimientos.length === 0" @click="exportCsv">
                Exportar
            </button>
        </form>

        <p v-if="message" class="error" role="alert">{{ message }}</p>
        <p v-if="loading" role="status">Cargando movimientos...</p>
        <p v-else-if="movimientos.length === 0">No hay movimientos para los filtros seleccionados.</p>

        <div v-else class="history-table-wrapper">
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Sector</th>
                        <th>Ubicación</th>
                        <th>Operador ingreso</th>
                        <th>Operador pago</th>
                        <th>Patente</th>
                        <th>Ingreso</th>
                        <th>Salida</th>
                        <th>Monto</th>
                        <th>Forma pago</th>
                        <th>Tiempo</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="movement in movimientos" :key="movement.id">
                        <td>{{ formatDate(movement.fecha_hora_ingreso) }}</td>
                        <td>{{ sectorName(movement) }}</td>
                        <td>{{ locationName(movement) }}</td>
                        <td>{{ operatorName(movement) }}</td>
                        <td>{{ operatorName(movement) }}</td>
                        <td>{{ movement.vehiculo?.patente || 'Sin patente' }}</td>
                        <td>{{ formatTime(movement.fecha_hora_ingreso) }}</td>
                        <td>{{ formatTime(movement.fecha_hora_salida) }}</td>
                        <td>{{ formatMoney(movement.monto_calculado) }}</td>
                        <td>{{ formatPaymentMethod(movement.pago?.forma_pago) }}</td>
                        <td>{{ movement.tiempo_minutos }} min.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </main>
</template>
