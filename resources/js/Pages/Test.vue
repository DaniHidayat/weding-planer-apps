<script setup lang="ts">
defineProps<{
    pesan: string;
}>();
</script>

<template>
    <main>
        <h1>Uji Inertia</h1>
        <p>{{ pesan }}</p>
    </main>
</template>
