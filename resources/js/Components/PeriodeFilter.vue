<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck } from 'lucide-vue-next';
import { tanggalLengkap } from '../format';
import { kelasInput, kelasTombolUtama } from '../ui';

// Pemilih periode laporan. Dipakai Keuangan, Penjualan, dan laporan Kepala.
//   url     : halaman yang dimuat ulang
//   periode : { kunci, dari, sampai } dari server
//   extra   : parameter lain yang dipertahankan (saringan, pencarian)
const props = defineProps({
    url: { type: String, required: true },
    periode: { type: Object, required: true },
    extra: { type: Object, default: () => ({}) },
    hariIni: String,
});

const pilihan = [
    { kunci: 'bulan-ini', label: 'Bulan ini' },
    { kunci: 'bulan-lalu', label: 'Bulan lalu' },
    { kunci: 'tahun-ini', label: 'Tahun ini' },
    { kunci: 'semua', label: 'Semua' },
    { kunci: 'kustom', label: 'Pilih tanggal' },
];

const dari = ref(props.periode.dari ?? '');
const sampai = ref(props.periode.sampai ?? '');
const kustomTerbuka = ref(props.periode.kunci === 'kustom');
const pesan = ref('');

const kirim = (params) => {
    router.get(props.url, { ...props.extra, ...params }, { preserveState: true, replace: true, preserveScroll: true });
};

const aktif = (kunci) => (kunci === 'kustom' ? kustomTerbuka.value : !kustomTerbuka.value && props.periode.kunci === kunci);

const pilih = (kunci) => {
    pesan.value = '';

    if (kunci === 'kustom') {
        kustomTerbuka.value = true;
        return;
    }

    kustomTerbuka.value = false;
    kirim({ periode: kunci });
};

const terapkan = () => {
    if (!dari.value || !sampai.value) {
        pesan.value = 'Isi tanggal mulai dan tanggal akhir dulu, lalu tekan Terapkan.';
        return;
    }

    pesan.value = '';
    kirim({ periode: 'kustom', dari: dari.value, sampai: sampai.value });
};

const keterangan = computed(() =>
    props.periode.dari && props.periode.sampai
        ? `${tanggalLengkap(props.periode.dari)} – ${tanggalLengkap(props.periode.sampai)}`
        : 'Semua periode',
);
</script>

<template>
    <section class="space-y-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200" aria-label="Periode laporan">
        <div role="group" aria-label="Pilih periode" class="flex flex-wrap gap-2">
            <button
                v-for="p in pilihan"
                :key="p.kunci"
                type="button"
                :aria-pressed="aktif(p.kunci)"
                class="inline-flex min-h-11 items-center gap-2 rounded-lg border-2 px-4 text-base font-semibold"
                :class="aktif(p.kunci)
                    ? 'border-aksen-gelap bg-aksen-lembut text-aksen-gelap'
                    : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50'"
                @click="pilih(p.kunci)"
            >
                <CircleCheck v-if="aktif(p.kunci)" class="size-5" aria-hidden="true" />
                {{ p.label }}
            </button>
        </div>

        <div v-if="kustomTerbuka" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="periode-dari" class="mb-1 block text-base font-medium text-slate-800">Dari tanggal</label>
                <input id="periode-dari" v-model="dari" type="date" :max="hariIni" :class="kelasInput" />
            </div>
            <div>
                <label for="periode-sampai" class="mb-1 block text-base font-medium text-slate-800">Sampai tanggal</label>
                <input id="periode-sampai" v-model="sampai" type="date" :class="kelasInput" />
            </div>
            <button type="button" :class="kelasTombolUtama" @click="terapkan">Terapkan</button>
        </div>

        <p v-if="pesan" role="alert" class="flex items-start gap-1.5 text-base text-red-800">
            <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            {{ pesan }}
        </p>

        <p class="text-base text-slate-700">Periode: <strong class="text-slate-900">{{ keterangan }}</strong></p>
    </section>
</template>
