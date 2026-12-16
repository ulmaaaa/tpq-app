<script setup>
import { Head } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck } from 'lucide-vue-next';
import KartuPersen from '../../../Components/KartuPersen.vue';
import PeriodeFilter from '../../../Components/PeriodeFilter.vue';
import TabLaporan from '../../../Components/TabLaporan.vue';
import { desimal } from '../../../format';

defineProps({
    judul: String,
    periode: Object,
    kkm: Number,
    perKelas: Object,   // { kelompok: [...], total: {...} }
    perMateri: Object,
});
</script>

<template>
    <Head title="Rekap nilai" />

    <div class="space-y-4">
        <TabLaporan aktif="nilai" :periode="periode" />
        <PeriodeFilter url="/kepala/laporan/nilai" :periode="periode" />

        <p class="text-base text-slate-700">
            Nilai {{ kkm }} ke atas berstatus <strong>Lulus</strong>, di bawahnya <strong>Perlu ulang</strong>. Dihitung dari nilai yang dicatat pada periode ini,
            per kelas murid saat ini.
        </p>

        <KartuPersen
            judul="Seluruh kelas"
            :subjudul="`${perKelas.total.jumlah} nilai tercatat · rata-rata ${desimal(perKelas.total.rata)}`"
            :persen="perKelas.total.persen_lulus"
            keterangan="lulus"
            kosong="Belum ada nilai yang tercatat pada periode ini."
            menonjol
        >
            <ul class="flex flex-wrap gap-x-5 gap-y-1 text-base text-slate-900">
                <li class="flex items-center gap-1.5"><CircleCheck class="size-5 text-green-800" aria-hidden="true" /> Lulus {{ perKelas.total.lulus }}</li>
                <li class="flex items-center gap-1.5"><CircleAlert class="size-5 text-amber-800" aria-hidden="true" /> Perlu ulang {{ perKelas.total.ulang }}</li>
            </ul>
        </KartuPersen>

        <h2 class="text-lg font-bold text-slate-900">Per kelas</h2>
        <div class="grid gap-3 md:grid-cols-2">
            <KartuPersen
                v-for="k in perKelas.kelompok"
                :key="k.id"
                :judul="k.nama"
                :subjudul="`${k.jumlah} nilai · rata-rata ${desimal(k.rata)}`"
                :persen="k.persen_lulus"
                keterangan="lulus"
                kosong="Belum ada nilai pada periode ini."
            >
                <ul class="flex flex-wrap gap-x-5 gap-y-1 text-base text-slate-900">
                    <li class="flex items-center gap-1.5"><CircleCheck class="size-5 text-green-800" aria-hidden="true" /> Lulus {{ k.lulus }}</li>
                    <li class="flex items-center gap-1.5"><CircleAlert class="size-5 text-amber-800" aria-hidden="true" /> Perlu ulang {{ k.ulang }}</li>
                </ul>
            </KartuPersen>
        </div>

        <h2 class="text-lg font-bold text-slate-900">Per materi</h2>
        <div class="grid gap-3 md:grid-cols-2">
            <KartuPersen
                v-for="m in perMateri.kelompok"
                :key="m.id"
                :judul="m.nama"
                :subjudul="`${m.jumlah} nilai · rata-rata ${desimal(m.rata)}`"
                :persen="m.persen_lulus"
                keterangan="lulus"
                kosong="Belum ada nilai pada periode ini."
            >
                <ul class="flex flex-wrap gap-x-5 gap-y-1 text-base text-slate-900">
                    <li class="flex items-center gap-1.5"><CircleCheck class="size-5 text-green-800" aria-hidden="true" /> Lulus {{ m.lulus }}</li>
                    <li class="flex items-center gap-1.5"><CircleAlert class="size-5 text-amber-800" aria-hidden="true" /> Perlu ulang {{ m.ulang }}</li>
                </ul>
            </KartuPersen>
        </div>
    </div>
</template>
