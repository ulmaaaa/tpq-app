<script setup>
import { computed } from 'vue';
import { persenId } from '../format';

// Kartu dengan angka persen besar dan bilah progres. Persen null = belum ada data.
// Teks selalu menyertai bilah, jadi informasinya tidak bergantung pada warna.
const props = defineProps({
    judul: { type: String, required: true },
    subjudul: String,
    persen: { type: Number, default: null },
    keterangan: { type: String, required: true }, // contoh: "hadir", "lulus"
    kosong: { type: String, default: 'Belum ada data pada periode ini.' },
    menonjol: Boolean,
});

const lebar = computed(() => (props.persen === null ? 0 : Math.max(0, Math.min(100, props.persen))));
</script>

<template>
    <article class="rounded-2xl p-4 ring-1 ring-slate-200" :class="menonjol ? 'bg-aksen-lembut' : 'bg-white'">
        <h3 class="text-lg font-bold text-slate-900">{{ judul }}</h3>
        <p v-if="subjudul" class="text-base text-slate-600">{{ subjudul }}</p>

        <template v-if="persen !== null">
            <p class="mt-2 text-3xl font-bold text-slate-900">
                {{ persenId(persen) }} <span class="text-lg font-semibold text-slate-700">{{ keterangan }}</span>
            </p>
            <div
                class="mt-2 h-3 overflow-hidden rounded-full bg-slate-200"
                role="progressbar"
                :aria-valuenow="lebar"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-label="`${persenId(persen)} ${keterangan}`"
            >
                <div class="h-full rounded-full bg-aksen-gelap" :style="{ width: lebar + '%' }" />
            </div>
        </template>
        <p v-else class="mt-2 text-base text-slate-700">{{ kosong }}</p>

        <div class="mt-3"><slot /></div>
    </article>
</template>
