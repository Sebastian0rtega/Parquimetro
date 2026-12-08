<script setup>
import { onMounted, reactive, ref } from 'vue';

const operators = ref([]);
const loading = ref(true);
const editingId = ref(null);
const message = ref('');
const messageIsError = ref(false);
const fieldErrors = ref({});
const form = reactive({ Rut: '', nombre: '', estado: 'activo' });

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

async function loadOperators() {
    try {
        operators.value = await request('/operadores/datos');
    } catch (error) {
        showError(error);
    } finally {
        loading.value = false;
    }
}

function resetForm() {
    editingId.value = null;
    form.Rut = '';
    form.nombre = '';
    form.estado = 'activo';
    fieldErrors.value = {};
}

function editOperator(operator) {
    editingId.value = operator.id;
    form.Rut = operator.Rut;
    form.nombre = operator.nombre;
    form.estado = operator.estado;
    fieldErrors.value = {};
    message.value = '';
}

function showError(error) {
    message.value = error.status === 422 ? 'Revisa los campos indicados.' : error.message;
    messageIsError.value = true;
    fieldErrors.value = error.errors || {};
}

async function saveOperator() {
    const isEditing = editingId.value !== null;
    const url = isEditing ? `/operadores/${editingId.value}` : '/operadores';

    message.value = '';
    fieldErrors.value = {};

    try {
        const saved = await request(url, isEditing ? 'PUT' : 'POST', { ...form });
        operators.value = operators.value
            .filter((operator) => operator.id !== saved.id)
            .concat(saved)
            .sort((left, right) => left.nombre.localeCompare(right.nombre, 'es'));
        resetForm();
        message.value = isEditing ? 'Operador actualizado.' : 'Operador creado.';
        messageIsError.value = false;
    } catch (error) {
        showError(error);
    }
}

async function toggleStatus(operator) {
    const estado = operator.estado === 'activo' ? 'inactivo' : 'activo';
    message.value = '';

    try {
        const updated = await request(`/operadores/${operator.id}/estado`, 'PATCH', { estado });
        operators.value = operators.value.map((item) => item.id === updated.id ? updated : item);
        if (editingId.value === updated.id) {
            form.estado = updated.estado;
        }
        message.value = estado === 'activo' ? 'Operador reactivado.' : 'Operador inactivado.';
        messageIsError.value = false;
    } catch (error) {
        showError(error);
    }
}

onMounted(loadOperators);
</script>

<template>
    <main>
        <nav class="catalog-links" aria-label="Secciones">
            <a href="/dashboard">Dashboard</a>
            <a href="/operadores" aria-current="page">Operadores</a>
            <a href="/maestros">Maestros</a>
            <a href="/clientes-vehiculos">Clientes y vehículos</a>
            <a href="/movimientos">Movimientos</a>
            <a href="/pagos">Pagos</a>
            <a href="/historial-movimientos">Historial</a>
            <a href="/informes-recaudacion">Informes</a>
        </nav>

        <h1>Gestión de operadores</h1>
        <p>Registra operadores y cambia su estado.</p>

        <p v-if="message" :class="messageIsError ? 'error' : 'success'" role="status">
            {{ message }}
        </p>

        <section>
            <h2>{{ editingId ? 'Editar operador' : 'Nuevo operador' }}</h2>
            <form
                class="needs-validation"
                novalidate
                v-bootstrap-validation
                @submit.prevent="saveOperator"
            >
                <label for="rut">RUT</label>
                <input
                    id="rut"
                    v-model.trim="form.Rut"
                    class="form-control"
                    name="Rut"
                    maxlength="255"
                    required
                >
                <div class="invalid-feedback">Ingresa el RUT del operador.</div>
                <small v-if="fieldErrors.Rut" class="error">{{ fieldErrors.Rut[0] }}</small>

                <label for="nombre">Nombre</label>
                <input
                    id="nombre"
                    v-model.trim="form.nombre"
                    class="form-control"
                    name="nombre"
                    maxlength="255"
                    required
                >
                <div class="invalid-feedback">Ingresa el nombre del operador.</div>
                <small v-if="fieldErrors.nombre" class="error">{{ fieldErrors.nombre[0] }}</small>

                <label for="estado">Estado</label>
                <select id="estado" v-model="form.estado" class="form-select" name="estado" required>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
                <div class="invalid-feedback">Selecciona un estado.</div>

                <button class="btn btn-primary" type="submit">{{ editingId ? 'Guardar' : 'Crear' }}</button>
                <button v-if="editingId" class="btn btn-outline-secondary" type="button" @click="resetForm">
                    Cancelar
                </button>
            </form>
        </section>

        <section>
            <h2>Operadores</h2>
            <p v-if="loading">Cargando...</p>
            <p v-else-if="operators.length === 0">No hay operadores registrados.</p>

            <table v-else>
                <thead>
                    <tr>
                        <th>RUT</th>
                        <th>Nombre</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="operator in operators" :key="operator.id">
                        <td>{{ operator.Rut }}</td>
                        <td>{{ operator.nombre }}</td>
                        <td>{{ operator.estado }}</td>
                        <td>
                            <button type="button" @click="editOperator(operator)">Editar</button>
                            <button type="button" @click="toggleStatus(operator)">
                                {{ operator.estado === 'activo' ? 'Inactivar' : 'Reactivar' }}
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </main>
</template>
