<script setup>
import { computed, onMounted, reactive, ref } from 'vue';

function localDateInput() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

const filters = reactive({ fecha: localDateInput(), sector_id: '' });
const dashboard = ref(null);
const loading = ref(false);
const message = ref('');

const occupancyPercent = computed(() => {
    const total = dashboard.value?.espacios.total || 0;
    return total ? Math.round((dashboard.value.espacios.ocupados / total) * 100) : 0;
});

async function loadDashboard() {
    loading.value = true;
    message.value = '';

    try {
        const query = new URLSearchParams({ fecha: filters.fecha });
        if (filters.sector_id) {
            query.set('sector_id', filters.sector_id);
        }

        const response = await fetch(`/dashboard/datos?${query}`, {
            headers: { Accept: 'application/json' },
        });
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'No se pudo cargar el dashboard.');
        }

        dashboard.value = result;
    } catch (error) {
        message.value = error.message;
    } finally {
        loading.value = false;
    }
}

function formatMoney(value) {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        maximumFractionDigits: 0,
    }).format(value || 0);
}

function formatDate(value) {
    const [year, month, day] = value.split('-').map(Number);
    return new Intl.DateTimeFormat('es-CL').format(new Date(year, month - 1, day));
}

onMounted(loadDashboard);
</script>

<template>
    <main class="catalog-page dashboard-page">
        <nav class="catalog-links" aria-label="Secciones">
            <a href="/dashboard" aria-current="page">Dashboard</a>
            <a href="/operadores">Operadores</a>
            <a href="/maestros">Maestros</a>
            <a href="/clientes-vehiculos">Clientes y vehículos</a>
            <a href="/movimientos">Movimientos</a>
            <a href="/pagos">Pagos</a>
            <a href="/historial-movimientos">Historial</a>
            <a href="/informes-recaudacion">Informes</a>
        </nav>

        <h1>Dashboard diario</h1>
        <p>Consulta la ocupación y la recaudación registrada por fecha y sector.</p>

        <form class="dashboard-filters" v-bootstrap-validation @submit.prevent="loadDashboard">
            <label for="dashboard-date">Fecha</label>
            <input id="dashboard-date" v-model="filters.fecha" type="date" required>
            <div class="invalid-feedback">Selecciona una fecha válida.</div>

            <label for="dashboard-sector">Sector</label>
            <select id="dashboard-sector" v-model="filters.sector_id">
                <option value="">Todos los sectores</option>
                <option v-for="sector in dashboard?.sectores || []" :key="sector.id" :value="String(sector.id)">
                    {{ sector.nombre || `Sector ${sector.id}` }}
                </option>
            </select>

            <button type="submit" :disabled="loading">
                {{ loading ? 'Cargando...' : 'Consultar' }}
            </button>
        </form>

        <p v-if="message" class="error" role="alert">{{ message }}</p>
        <p v-if="loading && !dashboard" role="status">Cargando dashboard...</p>

        <template v-if="dashboard">
            <p class="dashboard-date">Datos del {{ formatDate(dashboard.fecha) }}</p>

            <section class="dashboard-grid" aria-label="Resumen diario">
                <article class="dashboard-card occupancy-card">
                    <h2>Espacios</h2>
                    <div class="occupancy-chart" :style="{ '--occupancy': `${occupancyPercent}%` }">
                        <div class="occupancy-chart-center">
                            <strong>{{ dashboard.espacios.total }}</strong>
                            <span>espacios</span>
                        </div>
                    </div>
                    <p><span class="occupancy-dot occupied"></span>Ocupados: {{ dashboard.espacios.ocupados }}</p>
                    <p><span class="occupancy-dot free"></span>Libres: {{ dashboard.espacios.libres }}</p>
                </article>

                <article class="dashboard-card revenue-card">
                    <h2>Recaudado total</h2>
                    <strong>{{ formatMoney(dashboard.recaudacion.total) }}</strong>
                    <p>{{ dashboard.recaudacion.cantidad }} pagos registrados</p>
                </article>

                <article class="dashboard-card cash-card">
                    <h2>Pago en efectivo</h2>
                    <strong>{{ formatMoney(dashboard.recaudacion.efectivo) }}</strong>
                </article>

                <article class="dashboard-card card-payment-card">
                    <h2>Pago con tarjeta</h2>
                    <strong>{{ formatMoney(dashboard.recaudacion.tarjeta) }}</strong>
                    <p>Débito y crédito</p>
                </article>
            </section>
        </template>
    </main>
</template>
