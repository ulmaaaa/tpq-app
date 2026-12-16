<script setup>
import { Head } from '@inertiajs/vue3';
import { CircleCheck, CircleX, FileText, Thermometer } from 'lucide-vue-next';
import KartuPersen from '../../../Components/KartuPersen.vue';
import PeriodeFilter from '../../../Components/PeriodeFilter.vue';
import TabLaporan from '../../../Components/TabLaporan.vue';

defineProps({
    judul: String,
    periode: Object,
    rekap: Object, // { kelas: [...], total: {...} }
});
</script>

<template>
    <Head title="Rekap absensi" />

    <div class="space-y-4">
        <TabLaporan aktif="absensi" :periode="periode" />
        <PeriodeFilter url="/kepala/laporan/absensi" :periode="periode" />

        <p class="text-base text-slate-700">
            Persen kehadiran = jumlah <strong>hadir</strong> dibagi seluruh catatan absensi (hadir, izin, sakit, alpa) pada periode ini.
        </p>

        <KartuPersen
            judul="Seluruh kelas"
            :subjudul="`${rekap.total.murid_aktif} murid aktif · ${rekap.total.total} catatan absensi`"
            :persen="rekap.total.persen_hadir"
            keterangan="hadir"
            kosong="Belum ada absensi yang tercatat pada periode ini."
            menonjol
        >
            <ul class="grid grid-cols-2 gap-x-3 gap-y-1 text-base text-slate-900">
                <li class="flex items-center gap-1.5"><CircleCheck class="size-5 text-green-800" aria-hidden="true" /> Hadir {{ rekap.total.hadir }}</li>
                <li class="flex items-center gap-1.5"><FileText class="size-5 text-blue-800" aria-hidden="true" /> Izin {{ rekap.total.izin }}</li>
                <li class="flex items-center gap-1.5"><Thermometer class="size-5 text-amber-800" aria-hidden="true" /> Sakit {{ rekap.total.sakit }}</li>
                <li class="flex items-center gap-1.5"><CircleX class="size-5 text-red-800" aria-hidden="true" /> Alpa {{ rekap.total.alpa }}</li>
            </ul>
        </KartuPersen>

        <h2 class="text-lg font-bold text-slate-900">Per kelas</h2>
        <p v-if="rekap.kelas.length === 0" class="rounded-2xl bg-white p-4 text-base text-slate-700 ring-1 ring-slate-200">Belum ada kelas.</p>

        <div class="grid gap-3 md:grid-cols-2">
            <KartuPersen
                v-for="k in rekap.kelas"
                :key="k.id"
                :judul="k.nama_kelas"
                :subjudul="`${k.guru ?? 'Belum ada guru'} · ${k.murid_aktif} murid · ${k.hari} hari absensi`"
                :persen="k.persen_hadir"
                keterangan="hadir"
                kosong="Belum ada absensi pada periode ini."
            >
                <ul class="grid grid-cols-2 gap-x-3 gap-y-1 text-base text-slate-900">
                    <li class="flex items-center gap-1.5"><CircleCheck class="size-5 text-green-800" aria-hidden="true" /> Hadir {{ k.hadir }}</li>
                    <li class="flex items-center gap-1.5"><FileText class="size-5 text-blue-800" aria-hidden="true" /> Izin {{ k.izin }}</li>
                    <li class="flex items-center gap-1.5"><Thermometer class="size-5 text-amber-800" aria-hidden="true" /> Sakit {{ k.sakit }}</li>
                    <li class="flex items-center gap-1.5"><CircleX class="size-5 text-red-800" aria-hidden="true" /> Alpa {{ k.alpa }}</li>
                </ul>
            </KartuPersen>
        </div>
    </div>
</template>
