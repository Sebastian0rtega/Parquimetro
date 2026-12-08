<script setup>
import { onMounted, reactive, ref } from 'vue';

const activeCatalog = ref('sectores');
const loading = ref(true);
const message = ref('');
const messageIsError = ref(false);
const fieldErrors = ref({});
const sectores = ref([]);
const ubicaciones = ref([]);
const parquimetros = ref([]);
const estacionamientos = ref([]);
const editing = reactive({
    sectores: null,
    ubicaciones: null,
    parquimetros: null,
    estacionamientos: null,
});
const forms = reactive({
    sectores: { nombre: '', tarifa_adicional: 0, signo: '+', disponibilidad: 'disponible' },
    ubicaciones: { sector_id: '', nombre: '', tarifa: 0, disponibilidad: 'disponible' },
    parquimetros: { ubicacion_id: '', codigo: '', descripcion: '', disponibilidad: 'disponible' },
    estacionamientos: { ubicacion_id: '', codigo_espacio: '', estado: 'disponible' },
});
const defaults = {
    sectores: { ...forms.sectores },
    ubicaciones: { ...forms.ubicaciones },
    parquimetros: { ...forms.parquimetros },
    estacionamientos: { ...forms.estacionamientos },
};
const fields = {
    sectores: ['nombre', 'tarifa_adicional', 'signo', 'disponibilidad'],
    ubicaciones: ['sector_id', 'nombre', 'tarifa', 'disponibilidad'],
    parquimetros: ['ubicacion_id', 'codigo', 'descripcion', 'disponibilidad'],
    estacionamientos: ['ubicacion_id', 'codigo_espacio', 'estado'],
};
const endpoints = {
    sectores: '/sectores',
    ubicaciones: '/ubicaciones',
    parquimetros: '/parquimetros',
    estacionamientos: '/estacionamientos',
};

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
    message.value = error.status === 422 ? 'Revisa los campos indicados.' : error.message;
    messageIsError.value = true;
    fieldErrors.value = error.errors || {};
}

async function loadCatalogs() {
    try {
        const [sectorData, locationData, meterData, spaceData] = await Promise.all([
            request('/sectores/datos'),
            request('/ubicaciones/datos'),
            request('/parquimetros/datos'),
            request('/estacionamientos/datos'),
        ]);
        sectores.value = sectorData;
        ubicaciones.value = locationData;
        parquimetros.value = meterData;
        estacionamientos.value = spaceData;
    } catch (error) {
        showError(error);
    } finally {
        loading.value = false;
    }
}

function resetForm(type) {
    Object.assign(forms[type], defaults[type]);
    editing[type] = null;
    fieldErrors.value = {};
}

function edit(type, item) {
    editing[type] = item.id;
    for (const field of fields[type]) {
        forms[type][field] = item[field] ?? '';
    }
    message.value = '';
    fieldErrors.value = {};
}

async function save(type) {
    const isEditing = editing[type] !== null;
    const url = isEditing ? `${endpoints[type]}/${editing[type]}` : endpoints[type];
    message.value = '';
    fieldErrors.value = {};

    try {
        await request(url, isEditing ? 'PUT' : 'POST', { ...forms[type] });
        resetForm(type);
        message.value = isEditing ? 'Registro actualizado.' : 'Registro creado.';
        messageIsError.value = false;
        await loadCatalogs();
    } catch (error) {
        showError(error);
    }
}

async function toggleAvailability(type, item) {
    const isSpace = type === 'estacionamientos';
    const field = isSpace ? 'estado' : 'disponibilidad';
    const statusPath = isSpace ? 'estado' : 'disponibilidad';
    const nextStatus = item[field] === 'disponible' ? 'no disponible' : 'disponible';
    message.value = '';

    try {
        await request(`${endpoints[type]}/${item.id}/${statusPath}`, 'PATCH', { [field]: nextStatus });
        message.value = nextStatus === 'disponible' ? 'Registro reactivado.' : 'Registro inactivado.';
        messageIsError.value = false;
        await loadCatalogs();
    } catch (error) {
        showError(error);
    }
}

function locationLabel(location) {
    return location.sector ? `${location.nombre} (${location.sector.nombre})` : location.nombre;
}

onMounted(loadCatalogs);
</script>

<template>
    <main class="catalog-page">
        <nav class="catalog-links" aria-label="Secciones">
            <a href="/dashboard">Dashboard</a>
            <a href="/operadores">Operadores</a>
            <a href="/maestros" aria-current="page">Maestros</a>
            <a href="/clientes-vehiculos">Clientes y vehículos</a>
            <a href="/movimientos">Movimientos</a>
            <a href="/pagos">Pagos</a>
            <a href="/historial-movimientos">Historial</a>
            <a href="/informes-recaudacion">Informes</a>
        </nav>

        <h1>Gestión de maestros</h1>
        <p>Administra sectores, ubicaciones, parquímetros y espacios de estacionamiento.</p>

        <p v-if="message" :class="messageIsError ? 'error' : 'success'" role="status">
            {{ message }}
        </p>

        <nav class="catalog-tabs" aria-label="Catálogos">
            <button type="button" :aria-pressed="activeCatalog === 'sectores'" @click="activeCatalog = 'sectores'">
                Sectores
            </button>
            <button type="button" :aria-pressed="activeCatalog === 'ubicaciones'" @click="activeCatalog = 'ubicaciones'">
                Ubicaciones
            </button>
            <button type="button" :aria-pressed="activeCatalog === 'parquimetros'" @click="activeCatalog = 'parquimetros'">
                Parquímetros
            </button>
            <button type="button" :aria-pressed="activeCatalog === 'estacionamientos'" @click="activeCatalog = 'estacionamientos'">
                Espacios
            </button>
        </nav>

        <p v-if="loading">Cargando catálogos...</p>

        <template v-else>
            <section v-if="activeCatalog === 'sectores'">
                <h2>{{ editing.sectores ? 'Editar sector' : 'Nuevo sector' }}</h2>
                <form class="catalog-form" v-bootstrap-validation @submit.prevent="save('sectores')">
                    <label for="sector-nombre">Nombre</label>
                    <input id="sector-nombre" v-model.trim="forms.sectores.nombre" maxlength="255" required>
                    <div class="invalid-feedback">Ingresa el nombre del sector.</div>
                    <small v-if="fieldErrors.nombre" class="error">{{ fieldErrors.nombre[0] }}</small>

                    <label for="sector-ajuste">Ajuste de tarifa</label>
                    <input
                        id="sector-ajuste"
                        v-model.number="forms.sectores.tarifa_adicional"
                        type="number"
                        min="0"
                        step="1"
                        required
                    >
                    <div class="invalid-feedback">Ingresa un ajuste entero igual o mayor que cero.</div>
                    <small v-if="fieldErrors.tarifa_adicional" class="error">{{ fieldErrors.tarifa_adicional[0] }}</small>

                    <label for="sector-signo">Signo del ajuste</label>
                    <select id="sector-signo" v-model="forms.sectores.signo" required>
                        <option value="+">Sumar</option>
                        <option value="-">Restar</option>
                    </select>
                    <div class="invalid-feedback">Selecciona el signo del ajuste.</div>

                    <label for="sector-disponibilidad">Disponibilidad</label>
                    <select id="sector-disponibilidad" v-model="forms.sectores.disponibilidad" required>
                        <option value="disponible">Disponible</option>
                        <option value="no disponible">No disponible</option>
                    </select>
                    <div class="invalid-feedback">Selecciona una disponibilidad.</div>

                    <button type="submit">{{ editing.sectores ? 'Guardar' : 'Crear sector' }}</button>
                    <button v-if="editing.sectores" type="button" @click="resetForm('sectores')">Cancelar</button>
                </form>

                <h2>Sectores</h2>
                <p v-if="sectores.length === 0">No hay sectores registrados.</p>
                <table v-else>
                    <thead>
                        <tr><th>Nombre</th><th>Ajuste</th><th>Ubicaciones</th><th>Disponibilidad</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="sector in sectores" :key="sector.id">
                            <td>{{ sector.nombre || 'Sin nombre' }}</td>
                            <td>{{ sector.signo }} ${{ sector.tarifa_adicional }}</td>
                            <td>{{ sector.ubicaciones_count }}</td>
                            <td>{{ sector.disponibilidad }}</td>
                            <td>
                                <button type="button" @click="edit('sectores', sector)">Editar</button>
                                <button type="button" @click="toggleAvailability('sectores', sector)">
                                    {{ sector.disponibilidad === 'disponible' ? 'Inactivar' : 'Reactivar' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section v-else-if="activeCatalog === 'ubicaciones'">
                <h2>{{ editing.ubicaciones ? 'Editar ubicación' : 'Nueva ubicación' }}</h2>
                <form class="catalog-form" v-bootstrap-validation @submit.prevent="save('ubicaciones')">
                    <label for="ubicacion-sector">Sector</label>
                    <select id="ubicacion-sector" v-model.number="forms.ubicaciones.sector_id" required>
                        <option value="" disabled>Selecciona un sector</option>
                        <option v-for="sector in sectores" :key="sector.id" :value="sector.id">{{ sector.nombre || 'Sin nombre' }}</option>
                    </select>
                    <div class="invalid-feedback">Selecciona un sector.</div>
                    <small v-if="fieldErrors.sector_id" class="error">{{ fieldErrors.sector_id[0] }}</small>

                    <label for="ubicacion-nombre">Nombre</label>
                    <input id="ubicacion-nombre" v-model.trim="forms.ubicaciones.nombre" maxlength="255" required>
                    <div class="invalid-feedback">Ingresa el nombre de la ubicación.</div>
                    <small v-if="fieldErrors.nombre" class="error">{{ fieldErrors.nombre[0] }}</small>

                    <label for="ubicacion-tarifa">Tarifa</label>
                    <input
                        id="ubicacion-tarifa"
                        v-model.number="forms.ubicaciones.tarifa"
                        type="number"
                        min="0"
                        step="1"
                        required
                    >
                    <div class="invalid-feedback">Ingresa una tarifa entera igual o mayor que cero.</div>
                    <small v-if="fieldErrors.tarifa" class="error">{{ fieldErrors.tarifa[0] }}</small>

                    <label for="ubicacion-disponibilidad">Disponibilidad</label>
                    <select id="ubicacion-disponibilidad" v-model="forms.ubicaciones.disponibilidad" required>
                        <option value="disponible">Disponible</option>
                        <option value="no disponible">No disponible</option>
                    </select>
                    <div class="invalid-feedback">Selecciona una disponibilidad.</div>

                    <button type="submit">{{ editing.ubicaciones ? 'Guardar' : 'Crear ubicación' }}</button>
                    <button v-if="editing.ubicaciones" type="button" @click="resetForm('ubicaciones')">Cancelar</button>
                </form>

                <h2>Ubicaciones</h2>
                <p v-if="ubicaciones.length === 0">No hay ubicaciones registradas.</p>
                <table v-else>
                    <thead>
                        <tr><th>Nombre</th><th>Sector</th><th>Tarifa</th><th>Parquímetros</th><th>Espacios</th><th>Disponibilidad</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="ubicacion in ubicaciones" :key="ubicacion.id">
                            <td>{{ ubicacion.nombre }}</td>
                            <td>{{ ubicacion.sector?.nombre || 'Sin sector' }}</td>
                            <td>${{ ubicacion.tarifa }}</td>
                            <td>{{ ubicacion.parquimetros_count }}</td>
                            <td>{{ ubicacion.estacionamientos_count }}</td>
                            <td>{{ ubicacion.disponibilidad }}</td>
                            <td>
                                <button type="button" @click="edit('ubicaciones', ubicacion)">Editar</button>
                                <button type="button" @click="toggleAvailability('ubicaciones', ubicacion)">
                                    {{ ubicacion.disponibilidad === 'disponible' ? 'Inactivar' : 'Reactivar' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section v-else-if="activeCatalog === 'parquimetros'">
                <h2>{{ editing.parquimetros ? 'Editar parquímetro' : 'Nuevo parquímetro' }}</h2>
                <form class="catalog-form" v-bootstrap-validation @submit.prevent="save('parquimetros')">
                    <label for="parquimetro-ubicacion">Ubicación</label>
                    <select id="parquimetro-ubicacion" v-model.number="forms.parquimetros.ubicacion_id" required>
                        <option value="" disabled>Selecciona una ubicación</option>
                        <option v-for="ubicacion in ubicaciones" :key="ubicacion.id" :value="ubicacion.id">{{ locationLabel(ubicacion) }}</option>
                    </select>
                    <div class="invalid-feedback">Selecciona una ubicación.</div>
                    <small v-if="fieldErrors.ubicacion_id" class="error">{{ fieldErrors.ubicacion_id[0] }}</small>

                    <label for="parquimetro-codigo">Código</label>
                    <input id="parquimetro-codigo" v-model.trim="forms.parquimetros.codigo" maxlength="255" required>
                    <div class="invalid-feedback">Ingresa el código del parquímetro.</div>
                    <small v-if="fieldErrors.codigo" class="error">{{ fieldErrors.codigo[0] }}</small>

                    <label for="parquimetro-descripcion">Descripción</label>
                    <input
                        id="parquimetro-descripcion"
                        v-model.trim="forms.parquimetros.descripcion"
                        maxlength="255"
                        required
                    >
                    <div class="invalid-feedback">Ingresa la descripción.</div>
                    <small v-if="fieldErrors.descripcion" class="error">{{ fieldErrors.descripcion[0] }}</small>

                    <label for="parquimetro-disponibilidad">Disponibilidad</label>
                    <select id="parquimetro-disponibilidad" v-model="forms.parquimetros.disponibilidad" required>
                        <option value="disponible">Disponible</option>
                        <option value="no disponible">No disponible</option>
                    </select>
                    <div class="invalid-feedback">Selecciona una disponibilidad.</div>

                    <button type="submit">{{ editing.parquimetros ? 'Guardar' : 'Crear parquímetro' }}</button>
                    <button v-if="editing.parquimetros" type="button" @click="resetForm('parquimetros')">Cancelar</button>
                </form>

                <h2>Parquímetros</h2>
                <p v-if="parquimetros.length === 0">No hay parquímetros registrados.</p>
                <table v-else>
                    <thead>
                        <tr><th>Código</th><th>Descripción</th><th>Ubicación</th><th>Disponibilidad</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="parquimetro in parquimetros" :key="parquimetro.id">
                            <td>{{ parquimetro.codigo }}</td>
                            <td>{{ parquimetro.descripcion }}</td>
                            <td>{{ parquimetro.ubicacion ? locationLabel(parquimetro.ubicacion) : 'Sin ubicación' }}</td>
                            <td>{{ parquimetro.disponibilidad }}</td>
                            <td>
                                <button type="button" @click="edit('parquimetros', parquimetro)">Editar</button>
                                <button type="button" @click="toggleAvailability('parquimetros', parquimetro)">
                                    {{ parquimetro.disponibilidad === 'disponible' ? 'Inactivar' : 'Reactivar' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section v-else>
                <h2>{{ editing.estacionamientos ? 'Editar espacio' : 'Nuevo espacio' }}</h2>
                <form class="catalog-form" v-bootstrap-validation @submit.prevent="save('estacionamientos')">
                    <label for="espacio-ubicacion">Ubicación</label>
                    <select id="espacio-ubicacion" v-model.number="forms.estacionamientos.ubicacion_id" required>
                        <option value="" disabled>Selecciona una ubicación</option>
                        <option v-for="ubicacion in ubicaciones" :key="ubicacion.id" :value="ubicacion.id">{{ locationLabel(ubicacion) }}</option>
                    </select>
                    <div class="invalid-feedback">Selecciona una ubicación.</div>
                    <small v-if="fieldErrors.ubicacion_id" class="error">{{ fieldErrors.ubicacion_id[0] }}</small>

                    <label for="espacio-codigo">Código del espacio</label>
                    <input
                        id="espacio-codigo"
                        v-model.trim="forms.estacionamientos.codigo_espacio"
                        maxlength="255"
                        required
                    >
                    <div class="invalid-feedback">Ingresa el código del espacio.</div>
                    <small v-if="fieldErrors.codigo_espacio" class="error">{{ fieldErrors.codigo_espacio[0] }}</small>

                    <label for="espacio-estado">Estado</label>
                    <select id="espacio-estado" v-model="forms.estacionamientos.estado" required>
                        <option value="disponible">Disponible</option>
                        <option value="no disponible">No disponible</option>
                    </select>
                    <div class="invalid-feedback">Selecciona un estado.</div>

                    <button type="submit">{{ editing.estacionamientos ? 'Guardar' : 'Crear espacio' }}</button>
                    <button v-if="editing.estacionamientos" type="button" @click="resetForm('estacionamientos')">Cancelar</button>
                </form>

                <h2>Espacios</h2>
                <p v-if="estacionamientos.length === 0">No hay espacios registrados.</p>
                <table v-else>
                    <thead>
                        <tr><th>Código</th><th>Ubicación</th><th>Estado</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="espacio in estacionamientos" :key="espacio.id">
                            <td>{{ espacio.codigo_espacio }}</td>
                            <td>{{ espacio.ubicacion ? locationLabel(espacio.ubicacion) : 'Sin ubicación' }}</td>
                            <td>{{ espacio.ocupado ? 'Ocupado' : espacio.estado }}</td>
                            <td>
                                <button type="button" :disabled="espacio.ocupado" @click="edit('estacionamientos', espacio)">Editar</button>
                                <button type="button" :disabled="espacio.ocupado" @click="toggleAvailability('estacionamientos', espacio)">
                                    {{ espacio.estado === 'disponible' ? 'Inactivar' : 'Reactivar' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </template>
    </main>
</template>
