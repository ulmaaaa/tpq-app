<script setup>
import { computed } from 'vue';
import TabHalaman from './TabHalaman.vue';

// Empat segmen Laporan Kepala. Berpindah segmen mempertahankan periode yang sedang dilihat.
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

const query = computed(() => {
    if (props.periode.kunci === 'bulan-ini') return '';

    const p = new URLSearchParams({ periode: props.periode.kunci });
    if (props.periode.kunci === 'kustom') {
        p.set('dari', props.periode.dari);
        p.set('sampai', props.periode.sampai);
    }

    return `?${p.toString()}`;
});

const tab = computed(() => segmen.map((s) => ({ kunci: s.kunci, label: s.label, href: s.jalur + query.value })));
</script>

<template>
    <TabHalaman :tab="tab" :aktif="aktif" label="Segmen laporan" />
</template>
