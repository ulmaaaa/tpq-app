<script setup>
import TabHalaman from './TabHalaman.vue';

// Empat segmen Laporan Kepala. Berpindah segmen kembali ke periode Bulan ini.
const props = defineProps({
    aktif: { type: String, required: true },
    periode: { type: Object, required: true }, // { kunci, dari, sampai }
});

const segmen = [
    { kunci: 'keuangan', label: 'Keuangan', jalur: '/kepala/laporan' },
    { kunci: 'penjualan', label: 'Penjualan', jalur: '/kepala/laporan/penjualan' },
    { kunci: 'absensi', label: 'Absensi', jalur: '/kepala/laporan/absensi' },
    { kunci: 'nilai', label: 'Nilai', jalur: '/kepala/laporan/nilai' },
];

// Sengaja tanpa parameter periode: tiap segmen selalu dibuka dengan "Bulan ini" (bawaan).
const tab = segmen.map((s) => ({ kunci: s.kunci, label: s.label, href: s.jalur }));
</script>

<template>
    <TabHalaman :tab="tab" :aktif="aktif" label="Segmen laporan" />
</template>
