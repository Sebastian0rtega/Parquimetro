<script setup>
import { computed, onMounted, reactive, ref } from 'vue';

function localDateInput() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

const today = localDateInput();
const groupings = [
    { id: 'operador', label: 'Operador', allLabel: 'Todos los operadores', optionsKey: 'operadores' },
    { id: 'sector', label: 'Sector', allLabel: 'Todos los sectores', optionsKey: 'sectores' },
    { id: 'ubicacion', label: 'Ubicación', allLabel: 'Todas las ubicaciones', optionsKey: 'ubicaciones' },
];
const filters = reactive({
    desde: today,
    hasta: today,
    operador_id: '',
    sector_id: '',
    ubicacion_id: '',
    agrupacion: 'operador',
});
const opciones = reactive({
    operadores: [],
    sectores: [],
    ubicaciones: [],
});
const report = ref({ filas: [], totales: null });
const loading = ref(false);
const message = ref('');
const grouping = computed(() => groupings.find((item) => item.id === filters.agrupacion));
const groupingOptions = computed(() => opciones[grouping.value.optionsKey]);
const groupingFilterId = computed({
    get: () => filters[`${filters.agrupacion}_id`],
    set: (value) => {
        filters[`${filters.agrupacion}_id`] = value;
    },
});

async function request(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    const result = await response.json();

    if (!response.ok) {
        throw new Error(result.message || 'No se pudo cargar el informe.');
    }

    return result;
}

async function loadOptions() {
    const result = await request('/informes-recaudacion/opciones');
    Object.assign(opciones, result);
}

async function loadReport() {
    loading.value = true;
    message.value = '';

    try {
        const query = new URLSearchParams({
            agrupacion: filters.agrupacion,
            desde: filters.desde,
            hasta: filters.hasta,
        });
        const groupingId = filters[`${filters.agrupacion}_id`];
        if (groupingId) {
            query.set(`${filters.agrupacion}_id`, groupingId);
        }

        report.value = await request(`/informes-recaudacion/datos?${query}`);
    } catch (error) {
        message.value = error.message;
    } finally {
        loading.value = false;
    }
}

function selectGrouping(grouping) {
    if (filters.agrupacion === grouping) {
        return;
    }

    filters.agrupacion = grouping;
    loadReport();
}

function formatMoney(value) {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        maximumFractionDigits: 0,
    }).format(value || 0);
}

function csvCell(value) {
    const text = String(value ?? '');
    const safeText = /^[\t\r\n ]*[=+\-@]/.test(text) ? `'${text}` : text;

    return `"${safeText.replace(/"/g, '""')}"`;
}

function exportCsv() {
    const headers = ['Grupo', 'Cantidad', 'Recaudado', 'Efectivo', 'Crédito', 'Débito', 'Ticket promedio'];
    const rows = report.value.filas.map((row) => [
        row.nombre,
        row.cantidad,
        row.recaudado,
        row.efectivo,
        row.credito,
        row.debito,
        row.ticket_promedio,
    ]);
    rows.push([
        'TOTAL',
        report.value.totales.cantidad,
        report.value.totales.recaudado,
        report.value.totales.efectivo,
        report.value.totales.credito,
        report.value.totales.debito,
        report.value.totales.ticket_promedio,
    ]);

    const csv = [headers, ...rows]
        .map((row) => row.map(csvCell).join(';'))
        .join('\r\n');
    const blob = new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `informe-recaudacion-${filters.agrupacion}-${filters.desde}-a-${filters.hasta}.csv`;
    link.click();
    URL.revokeObjectURL(url);
}

onMounted(async () => {
    try {
        await loadOptions();
        await loadReport();
    } catch (error) {
        message.value = error.message;
    }
});
</script>

<template>
    <main class="catalog-page revenue-report-page">
        <nav class="catalog-links" aria-label="Secciones">
            <a href="/dashboard">Dashboard</a>
            <a href="/operadores">Operadores</a>
            <a href="/maestros">Maestros</a>
            <a href="/clientes-vehiculos">Clientes y vehículos</a>
            <a href="/movimientos">Movimientos</a>
            <a href="/pagos">Pagos</a>
            <a href="/historial-movimientos">Historial</a>
            <a href="/informes-recaudacion" aria-current="page">Informes</a>
        </nav>

        <h1>Informes de recaudación</h1>
        <p>Consulta pagos registrados y agrúpalos por operador, sector o ubicación.</p>

        <nav class="report-tabs" aria-label="Agrupar recaudación">
            <button
                v-for="grouping in groupings"
                :key="grouping.id"
                type="button"
                :aria-pressed="filters.agrupacion === grouping.id"
                @click="selectGrouping(grouping.id)"
            >
                {{ grouping.label }}
            </button>
        </nav>

        <form class="revenue-report-filters" v-bootstrap-validation @submit.prevent="loadReport">
            <div>
                <label for="report-from">Desde</label>
                <input
                    id="report-from"
                    v-model="filters.desde"
                    type="date"
                    :max="filters.hasta || undefined"
                    required
                >
                <div class="invalid-feedback">Selecciona una fecha desde válida.</div>
            </div>
            <div>
                <label for="report-to">Hasta</label>
                <input
                    id="report-to"
                    v-model="filters.hasta"
                    type="date"
                    :min="filters.desde || undefined"
                    required
                >
                <div class="invalid-feedback">Selecciona una fecha hasta válida.</div>
            </div>
            <div>
                <label for="report-group-filter">{{ grouping.label }}</label>
                <select
                    id="report-group-filter"
                    :key="filters.agrupacion"
                    v-model="groupingFilterId"
                >
                    <option value="">{{ grouping.allLabel }}</option>
                    <option v-for="option in groupingOptions" :key="option.id" :value="String(option.id)">
                        {{ option.nombre || `${grouping.label} ${option.id}` }}
                    </option>
                </select>
            </div>
            <button type="submit" :disabled="loading">{{ loading ? 'Buscando...' : 'Buscar' }}</button>
            <button
                type="button"
                class="history-export"
                :disabled="report.filas.length === 0"
                @click="exportCsv"
            >
                Exportar
            </button>
        </form>

        <p v-if="message" class="error" role="alert">{{ message }}</p>
        <p v-if="loading" role="status">Cargando informe...</p>
        <p v-else-if="report.filas.length === 0">No hay pagos para los filtros seleccionados.</p>

        <div v-else class="history-table-wrapper">
            <table class="revenue-report-table">
                <thead>
                    <tr>
                        <th>{{ grouping.label }}</th>
                        <th>Cantidad</th>
                        <th>Recaudado</th>
                        <th>Efectivo</th>
                        <th>Crédito</th>
                        <th>Débito</th>
                        <th>Ticket promedio</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in report.filas" :key="`${filters.agrupacion}-${row.id}`">
                        <td>{{ row.nombre }}</td>
                        <td>{{ row.cantidad }}</td>
                        <td>{{ formatMoney(row.recaudado) }}</td>
                        <td>{{ formatMoney(row.efectivo) }}</td>
                        <td>{{ formatMoney(row.credito) }}</td>
                        <td>{{ formatMoney(row.debito) }}</td>
                        <td>{{ formatMoney(row.ticket_promedio) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total</th>
                        <th>{{ report.totales.cantidad }}</th>
                        <th>{{ formatMoney(report.totales.recaudado) }}</th>
                        <th>{{ formatMoney(report.totales.efectivo) }}</th>
                        <th>{{ formatMoney(report.totales.credito) }}</th>
                        <th>{{ formatMoney(report.totales.debito) }}</th>
                        <th>{{ formatMoney(report.totales.ticket_promedio) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </main>
</template>
