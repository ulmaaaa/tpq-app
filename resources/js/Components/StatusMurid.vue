<script setup>
import { CircleCheck, CircleMinus, GraduationCap } from 'lucide-vue-next';

// Status selalu ikon + teks, tidak hanya warna.
defineProps({ status: String });

const tampil = {
    aktif: { label: 'Aktif', ikon: CircleCheck, kelas: 'bg-green-100 text-green-900' },
    nonaktif: { label: 'Nonaktif', ikon: CircleMinus, kelas: 'bg-slate-200 text-slate-900' },
    lulus: { label: 'Lulus', ikon: GraduationCap, kelas: 'bg-blue-100 text-blue-900' },
};
</script>

<template>
    <span v-if="tampil[status]" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-base font-semibold" :class="tampil[status].kelas">
        <component :is="tampil[status].ikon" class="size-4" aria-hidden="true" />
        {{ tampil[status].label }}
    </span>
</template>
