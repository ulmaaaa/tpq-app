<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { geserBulan, namaBulan } from '../../kalender';
import { Check, Clock, CirclePlus, CircleX } from 'lucide-vue-next';
import { desimal, tanggalLengkap } from '../../format';

const props = defineProps({ judul: String, murid: Object, idMurid: Number, bulan: String, bulanIni: String, wali: Object, hitung: Object, absensi: Array, nilai: Array });

// Riwayat hanya menampilkan ketidakhadiran; jumlah hadir tetap ada di ringkasan.
const tidakHadir = computed(() => props.absensi.filter((a) => a.status !== 'hadir'));

const STATUS = {
    hadir: { label: 'Hadir', ikon: Check, warna: 'bg-green-50 text-green-900' },
    izin: { label: 'Izin', ikon: Clock, warna: 'bg-blue-50 text-blue-900' },
    sakit: { label: 'Sakit', ikon: CirclePlus, warna: 'bg-amber-50 text-amber-900' },
    alpa: { label: 'Alpa', ikon: CircleX, warna: 'bg-red-50 text-red-900' },
};
const kartu = 'rounded-2xl border border-slate-200 bg-white p-4';
</script>

<template>
    <Head title="Detail murid" />

    <div class="space-y-4">
        <section :class="kartu">
            <h2 class="text-xl font-bold text-slate-900">{{ murid.nama }}</h2>
            <p class="text-base text-slate-600">{{ murid.kelas }} · NIS {{ murid.nis }} · {{ murid.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</p>
            <p v-if="murid.tanggal_lahir" class="mt-2 text-base">Lahir: {{ [murid.tempat_lahir, tanggalLengkap(murid.tanggal_lahir)].filter(Boolean).join(', ') }}</p>
            <p v-if="murid.alamat" class="text-base">Alamat: {{ murid.alamat }}</p>
        </section>

        <section :class="kartu">
            <h3 class="text-lg font-bold">Wali murid</h3>
            <p v-if="wali" class="text-base">{{ wali.nama }} ({{ wali.hubungan }}) · {{ wali.no_wa }}</p>
            <p v-else class="text-base text-slate-600">Belum ada data wali.</p>
        </section>

        <section :class="kartu">
            <h3 class="text-lg font-bold">Absensi</h3>
            <div class="mt-2 flex items-center justify-between gap-2">
                <Link :href="`/guru/murid/${idMurid}?bulan=${geserBulan(bulan, -1)}`" preserve-scroll class="flex size-11 items-center justify-center rounded-xl border border-slate-300" aria-label="Bulan sebelumnya">‹</Link>
                <p class="text-base font-semibold" aria-live="polite">{{ namaBulan(bulan) }}</p>
                <Link v-if="bulan < bulanIni" :href="`/guru/murid/${idMurid}?bulan=${geserBulan(bulan, 1)}`" preserve-scroll class="flex size-11 items-center justify-center rounded-xl border border-slate-300" aria-label="Bulan berikutnya">›</Link>
                <span v-else class="size-11" aria-hidden="true"></span>
            </div>
            <ul class="mt-2 grid grid-cols-2 gap-2">
                <li v-for="(s, kunci) in STATUS" :key="kunci" class="flex items-center gap-2 rounded-xl p-3 text-base font-semibold" :class="s.warna">
                    <component :is="s.ikon" class="size-5" aria-hidden="true" /> {{ hitung[kunci] }} {{ s.label }}
                </li>
            </ul>
            <p v-if="!absensi.length" class="mt-2 text-base text-slate-600">Belum ada catatan absensi pada bulan ini.</p>
            <p v-else-if="!tidakHadir.length" class="mt-2 text-base text-slate-600">Tidak ada izin, sakit, atau alpa pada bulan ini.</p>
            <ul class="mt-2 divide-y divide-slate-200">
                <li v-for="a in tidakHadir" :key="a.tanggal" class="flex justify-between gap-3 py-2 text-base">
                    <span>{{ tanggalLengkap(a.tanggal) }}<span v-if="a.keterangan" class="block text-sm text-slate-600">{{ a.keterangan }}</span></span>
                    <span class="self-start rounded-lg px-2 py-1 font-semibold" :class="STATUS[a.status].warna">{{ STATUS[a.status].label }}</span>
                </li>
            </ul>
        </section>

        <section :class="kartu">
            <h3 class="text-lg font-bold">Nilai terbaru</h3>
            <p v-if="!nilai.length" class="text-base text-slate-600">Belum ada nilai.</p>
            <ul class="divide-y divide-slate-200">
                <li v-for="n in nilai" :key="n.id" class="flex justify-between gap-3 py-2 text-base">
                    <span>{{ n.materi }}<span class="block text-slate-600">{{ tanggalLengkap(n.tanggal) }}</span></span>
                    <span class="text-right font-semibold" :class="n.lulus ? 'text-green-800' : 'text-orange-800'">
                        {{ desimal(n.nilai) }}<span class="block">{{ n.lulus ? '✓ Lulus' : '↻ Perlu ulang' }}</span>
                    </span>
                </li>
            </ul>
        </section>
    </div>
</template>
