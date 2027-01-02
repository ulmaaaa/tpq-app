<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { CircleCheck, CircleX, FileText, Thermometer } from 'lucide-vue-next';
import { tanggalPanjang } from '../../format';

defineProps({
    judul: String,
    kelas: Object,
    tanggal: String,
    ringkasan: Object,
    tidakHadir: Array,
});

const ikon = { izin: FileText, sakit: Thermometer, alpa: CircleX };
const label = { izin: 'Izin', sakit: 'Sakit', alpa: 'Alpa' };
</script>

<template>
    <Head title="Absensi tersimpan" />

    <div class="space-y-4">
        <p role="status" class="flex items-center gap-2 rounded-2xl border border-green-700 bg-green-50 p-4 text-base font-bold text-green-900">
            <CircleCheck class="size-5" aria-hidden="true" /> Absensi tersimpan
        </p>

        <section class="rounded-2xl border border-slate-200 bg-white p-4" aria-label="Ringkasan absensi">
            <p class="text-base text-slate-600">Ringkasan absensi</p>
            <h2 class="text-base font-bold text-slate-900">{{ kelas.nama_kelas }}</h2>
            <p class="text-base text-slate-600">{{ tanggalPanjang(tanggal) }}</p>
            <ul class="mt-3 grid grid-cols-2 gap-2 text-center text-base font-semibold">
                <li class="rounded-xl bg-green-50 p-3 text-green-900">✓ {{ ringkasan.hadir }} Hadir</li>
                <li class="rounded-xl bg-blue-50 p-3 text-blue-900">◷ {{ ringkasan.izin }} Izin</li>
                <li class="rounded-xl bg-amber-50 p-3 text-amber-900">⊞ {{ ringkasan.sakit }} Sakit</li>
                <li class="rounded-xl bg-red-50 p-3 text-red-900">⊗ {{ ringkasan.alpa }} Alpa</li>
            </ul>
        </section>

        <section v-if="tidakHadir.length" class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h3 class="text-lg font-bold text-slate-900">Murid yang tidak hadir</h3>
            <ul class="mt-3 divide-y divide-slate-200">
                <li v-for="m in tidakHadir" :key="m.id" class="py-3">
                    <p class="text-base font-semibold text-slate-900">{{ m.nama }}</p>
                    <p class="flex items-center gap-1.5 text-base text-slate-700">
                        <component :is="ikon[m.status]" class="size-5" aria-hidden="true" />
                        {{ label[m.status] }}<span v-if="m.keterangan"> · {{ m.keterangan }}</span>
                    </p>
                </li>
            </ul>
        </section>

        <div class="space-y-3 pt-2">
            <Link href="/guru/kelas-saya" class="flex h-12 w-full items-center justify-center rounded-lg bg-aksen-gelap text-base font-semibold text-white hover:bg-aksen">
                Kembali ke Kelas saya
            </Link>
            <Link :href="`/guru/absensi?tanggal=${tanggal}`" class="flex h-12 w-full items-center justify-center rounded-lg border border-slate-300 bg-white text-base font-semibold text-slate-800 hover:bg-slate-50">
                Ubah absensi
            </Link>
        </div>
    </div>
</template>
