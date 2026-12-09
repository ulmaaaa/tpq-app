<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    judul: String,
    modul: String,
});
</script>

<template>
    <Head :title="judul" />

    <div class="rounded-2xl bg-white p-6 ring-1 ring-slate-200">
        <h2 class="text-xl font-bold text-slate-900">{{ judul }}</h2>
        <p class="mt-2 text-base text-slate-600">
            Halaman ini masih kosong dan akan dibangun pada tahap {{ modul }}.
        </p>
    </div>
</template>
