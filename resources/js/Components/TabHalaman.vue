<script setup>
import { Link } from '@inertiajs/vue3';

// Tab antar-halaman yang berdekatan. Tab aktif ditandai tebal + garis bawah + aria-current (bukan hanya warna).
//   tab   : [{ kunci, label, href }]
//   aktif : kunci tab yang sedang dibuka
defineProps({
    tab: { type: Array, required: true },
    aktif: String,
    label: { type: String, default: 'Tab halaman' },
});
</script>

<template>
    <nav class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200 sm:gap-2" :aria-label="label">
        <Link
            v-for="t in tab"
            :key="t.kunci"
            :href="t.href"
            class="-mb-px inline-flex min-h-11 shrink-0 items-center border-b-4 px-3 text-base whitespace-nowrap sm:px-5"
            :class="aktif === t.kunci ? 'border-aksen font-bold text-aksen-gelap' : 'border-transparent font-medium text-slate-700 hover:text-slate-900'"
            :aria-current="aktif === t.kunci ? 'page' : undefined"
        >
            {{ t.label }}
        </Link>
    </nav>
</template>
