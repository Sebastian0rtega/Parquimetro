<script setup>
import { ref } from 'vue';

const clicks = ref(0);
</script>

<template>
    <main>
        <h1>Vue está funcionando</h1>
        <button type="button" @click="clicks++">
            Clics: {{ clicks }}
        </button>
    </main>
</template>
