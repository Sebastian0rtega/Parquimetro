<script setup>
import { onMounted, reactive, ref } from 'vue';

const activeSection = ref('clientes');
const loading = ref(true);
const message = ref('');
const messageIsError = ref(false);
const fieldErrors = ref({});
const clientes = ref([]);
const vehiculos = ref([]);
const editing = reactive({ clientes: null, vehiculos: null });
const forms = reactive({
    clientes: { rut: '', nombre: '', telefono: '', correo: '', estado: 'activo' },
    vehiculos: { cliente_id: '', patente: '', tipo_vehiculo: '', estado: 'activo' },
});
const defaults = {
    clientes: { ...forms.clientes },
    vehiculos: { ...forms.vehiculos },
};
const fields = {
    clientes: ['rut', 'nombre', 'telefono', 'correo', 'estado'],
    vehiculos: ['cliente_id', 'patente', 'tipo_vehiculo', 'estado'],
};
const endpoints = {
    clientes: '/clientes',
    vehiculos: '/vehiculos',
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
    message.value = error.status === 422 ? 'Revisa los datos ingresados.' : error.message;
    messageIsError.value = true;
    fieldErrors.value = error.errors || {};
}

async function loadData() {
    try {
        const [clientData, vehicleData] = await Promise.all([
            request('/clientes/datos'),
            request('/vehiculos/datos'),
        ]);
        clientes.value = clientData;
        vehiculos.value = vehicleData;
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
        await loadData();
    } catch (error) {
        showError(error);
    }
}

async function toggleStatus(type, item) {
    const estado = item.estado === 'activo' ? 'inactivo' : 'activo';
    message.value = '';

    try {
        await request(`${endpoints[type]}/${item.id}/estado`, 'PATCH', { estado });
        message.value = estado === 'activo' ? 'Registro reactivado.' : 'Registro inactivado.';
        messageIsError.value = false;
        await loadData();
    } catch (error) {
        showError(error);
    }
}

onMounted(loadData);
</script>

<template>
    <main class="catalog-page">
        <nav class="catalog-links" aria-label="Secciones">
            <a href="/dashboard">Dashboard</a>
            <a href="/operadores">Operadores</a>
            <a href="/maestros">Maestros</a>
            <a href="/clientes-vehiculos" aria-current="page">Clientes y vehículos</a>
            <a href="/movimientos">Movimientos</a>
            <a href="/pagos">Pagos</a>
            <a href="/historial-movimientos">Historial</a>
            <a href="/informes-recaudacion">Informes</a>
        </nav>

        <h1>Clientes y vehículos</h1>
        <p>Registra clientes y asocia sus vehículos.</p>

        <p v-if="message" :class="messageIsError ? 'error' : 'success'" role="status">
            {{ message }}
        </p>

        <nav class="catalog-tabs" aria-label="Administración">
            <button type="button" :aria-pressed="activeSection === 'clientes'" @click="activeSection = 'clientes'">
                Clientes
            </button>
            <button type="button" :aria-pressed="activeSection === 'vehiculos'" @click="activeSection = 'vehiculos'">
                Vehículos
            </button>
        </nav>

        <p v-if="loading">Cargando...</p>

        <template v-else>
            <section v-if="activeSection === 'clientes'">
                <h2>{{ editing.clientes ? 'Editar cliente' : 'Nuevo cliente' }}</h2>
                <form
                    class="catalog-form needs-validation"
                    novalidate
                    v-bootstrap-validation
                    @submit.prevent="save('clientes')"
                >
                    <label for="cliente-rut">RUT</label>
                    <input
                        id="cliente-rut"
                        v-model.trim="forms.clientes.rut"
                        class="form-control"
                        maxlength="255"
                        required
                    >
                    <div class="invalid-feedback">Ingresa el RUT del cliente.</div>
                    <small v-if="fieldErrors.rut" class="error">{{ fieldErrors.rut[0] }}</small>

                    <label for="cliente-nombre">Nombre</label>
                    <input
                        id="cliente-nombre"
                        v-model.trim="forms.clientes.nombre"
                        class="form-control"
                        maxlength="255"
                        required
                    >
                    <div class="invalid-feedback">Ingresa el nombre del cliente.</div>
                    <small v-if="fieldErrors.nombre" class="error">{{ fieldErrors.nombre[0] }}</small>

                    <label for="cliente-telefono">Teléfono</label>
                    <input
                        id="cliente-telefono"
                        v-model.trim="forms.clientes.telefono"
                        class="form-control"
                        type="tel"
                        maxlength="255"
                        required
                    >
                    <div class="invalid-feedback">Ingresa el teléfono del cliente.</div>
                    <small v-if="fieldErrors.telefono" class="error">{{ fieldErrors.telefono[0] }}</small>

                    <label for="cliente-correo">Correo</label>
                    <input
                        id="cliente-correo"
                        v-model.trim="forms.clientes.correo"
                        class="form-control"
                        type="email"
                        maxlength="255"
                        required
                    >
                    <div class="invalid-feedback">Ingresa un correo válido.</div>
                    <small v-if="fieldErrors.correo" class="error">{{ fieldErrors.correo[0] }}</small>

                    <label for="cliente-estado">Estado</label>
                    <select id="cliente-estado" v-model="forms.clientes.estado" class="form-select" required>
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                    <div class="invalid-feedback">Selecciona un estado.</div>

                    <button class="btn btn-primary" type="submit">
                        {{ editing.clientes ? 'Guardar' : 'Crear cliente' }}
                    </button>
                    <button
                        v-if="editing.clientes"
                        class="btn btn-outline-secondary"
                        type="button"
                        @click="resetForm('clientes')"
                    >
                        Cancelar
                    </button>
                </form>

                <h2>Clientes</h2>
                <p v-if="clientes.length === 0">No hay clientes registrados.</p>
                <table v-else>
                    <thead>
                        <tr><th>RUT</th><th>Nombre</th><th>Teléfono</th><th>Correo</th><th>Vehículos</th><th>Estado</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="cliente in clientes" :key="cliente.id">
                            <td>{{ cliente.rut }}</td>
                            <td>{{ cliente.nombre }}</td>
                            <td>{{ cliente.telefono }}</td>
                            <td>{{ cliente.correo }}</td>
                            <td>{{ cliente.vehiculos_count }}</td>
                            <td>{{ cliente.estado }}</td>
                            <td>
                                <button type="button" @click="edit('clientes', cliente)">Editar</button>
                                <button type="button" @click="toggleStatus('clientes', cliente)">
                                    {{ cliente.estado === 'activo' ? 'Inactivar' : 'Reactivar' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section v-else>
                <h2>{{ editing.vehiculos ? 'Editar vehículo' : 'Nuevo vehículo' }}</h2>
                <form
                    class="catalog-form needs-validation"
                    novalidate
                    v-bootstrap-validation
                    @submit.prevent="save('vehiculos')"
                >
                    <label for="vehiculo-cliente">Cliente</label>
                    <select
                        id="vehiculo-cliente"
                        v-model.number="forms.vehiculos.cliente_id"
                        class="form-select"
                        required
                    >
                        <option value="" disabled>Selecciona un cliente</option>
                        <option v-for="cliente in clientes" :key="cliente.id" :value="cliente.id">
                            {{ cliente.nombre }} — {{ cliente.rut }}{{ cliente.estado === 'inactivo' ? ' (inactivo)' : '' }}
                        </option>
                    </select>
                    <div class="invalid-feedback">Selecciona un cliente.</div>
                    <small v-if="fieldErrors.cliente_id" class="error">{{ fieldErrors.cliente_id[0] }}</small>

                    <label for="vehiculo-patente">Patente</label>
                    <input
                        id="vehiculo-patente"
                        v-model.trim="forms.vehiculos.patente"
                        class="form-control"
                        maxlength="255"
                        required
                    >
                    <div class="invalid-feedback">Ingresa la patente del vehículo.</div>
                    <small v-if="fieldErrors.patente" class="error">{{ fieldErrors.patente[0] }}</small>

                    <label for="vehiculo-tipo">Tipo de vehículo</label>
                    <input
                        id="vehiculo-tipo"
                        v-model.trim="forms.vehiculos.tipo_vehiculo"
                        class="form-control"
                        maxlength="255"
                        required
                    >
                    <div class="invalid-feedback">Ingresa el tipo de vehículo.</div>
                    <small v-if="fieldErrors.tipo_vehiculo" class="error">{{ fieldErrors.tipo_vehiculo[0] }}</small>

                    <label for="vehiculo-estado">Estado</label>
                    <select id="vehiculo-estado" v-model="forms.vehiculos.estado" class="form-select" required>
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                    <div class="invalid-feedback">Selecciona un estado.</div>

                    <button class="btn btn-primary" type="submit">
                        {{ editing.vehiculos ? 'Guardar' : 'Crear vehículo' }}
                    </button>
                    <button
                        v-if="editing.vehiculos"
                        class="btn btn-outline-secondary"
                        type="button"
                        @click="resetForm('vehiculos')"
                    >
                        Cancelar
                    </button>
                </form>

                <h2>Vehículos</h2>
                <p v-if="vehiculos.length === 0">No hay vehículos registrados.</p>
                <table v-else>
                    <thead>
                        <tr><th>Patente</th><th>Tipo</th><th>Cliente</th><th>Estado</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="vehiculo in vehiculos" :key="vehiculo.id">
                            <td>{{ vehiculo.patente }}</td>
                            <td>{{ vehiculo.tipo_vehiculo }}</td>
                            <td>{{ vehiculo.cliente ? `${vehiculo.cliente.nombre} (${vehiculo.cliente.rut})` : 'Sin cliente' }}</td>
                            <td>{{ vehiculo.estado }}</td>
                            <td>
                                <button type="button" @click="edit('vehiculos', vehiculo)">Editar</button>
                                <button type="button" @click="toggleStatus('vehiculos', vehiculo)">
                                    {{ vehiculo.estado === 'activo' ? 'Inactivar' : 'Reactivar' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </template>
    </main>
</template>
