<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { bacaDari, kelasTombolTepi, labelKembali } from '../ui';

// Kembali ke halaman asal bila datang dari halaman lain (?dari=...), kalau tidak ke daftar (fallback).
const props = defineProps({
    fallback: { type: String, required: true },
    labelFallback: { type: String, default: 'Kembali ke daftar' },
});

const page = usePage();
const tujuan = computed(() => bacaDari(page.url));
const href = computed(() => tujuan.value ?? props.fallback);
const label = computed(() => (tujuan.value ? labelKembali(tujuan.value) : props.labelFallback));
</script>

<template>
    <Link :href="href" :class="kelasTombolTepi">{{ label }}</Link>
</template>
