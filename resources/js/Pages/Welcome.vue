<script setup>
defineProps({ pesan: String });
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-violet-50">
        <h1 class="text-3xl font-bold text-violet-700">{{ pesan }}</h1>
    </div>
</template>