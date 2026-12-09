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
        <section class="rounded-2xl bg-white p-6 text-center ring-1 ring-slate-200">
            <CircleCheck class="mx-auto size-12 text-green-700" aria-hidden="true" />
            <h2 class="mt-2 text-xl font-bold text-slate-900">Absensi tersimpan</h2>
            <p class="mt-1 text-base text-slate-700">{{ kelas.nama_kelas }}</p>
            <p class="text-base text-slate-600">{{ tanggalPanjang(tanggal) }}</p>
        </section>

        <section class="grid grid-cols-2 gap-3" aria-label="Ringkasan absensi">
            <div class="rounded-2xl bg-green-50 p-4 text-center ring-1 ring-green-200">
                <p class="text-2xl font-bold text-green-900">{{ ringkasan.hadir }}</p>
                <p class="text-base text-green-900">Hadir</p>
            </div>
            <div class="rounded-2xl bg-blue-50 p-4 text-center ring-1 ring-blue-200">
                <p class="text-2xl font-bold text-blue-900">{{ ringkasan.izin }}</p>
                <p class="text-base text-blue-900">Izin</p>
            </div>
            <div class="rounded-2xl bg-amber-50 p-4 text-center ring-1 ring-amber-200">
                <p class="text-2xl font-bold text-amber-900">{{ ringkasan.sakit }}</p>
                <p class="text-base text-amber-900">Sakit</p>
            </div>
            <div class="rounded-2xl bg-red-50 p-4 text-center ring-1 ring-red-200">
                <p class="text-2xl font-bold text-red-900">{{ ringkasan.alpa }}</p>
                <p class="text-base text-red-900">Alpa</p>
            </div>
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
