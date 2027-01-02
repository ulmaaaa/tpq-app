<script setup>
import { Head, router } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';
import { desimal } from '../../format';
import { kelasInput, kelasTombolUtama } from '../../ui';

const props = defineProps({ judul: String, lembaga: String, guru: String, murid: Object, filter: Object, tahunAjaran: String, baris: Array, absensi: Object });
const ganti = (kunci, e) => router.get(`/guru/rapot/${props.murid.id}`, { ...props.filter, [kunci]: e.target.value });
const tahun = new Date().getFullYear();
const cetak = () => window.print();
const isi = (n) => (n === null ? '–' : desimal(n));
</script>

<template>
    <Head :title="`Rapot ${murid.nama}`" />

    <div class="space-y-3">
        <div class="grid grid-cols-2 gap-3 print:hidden">
            <label class="text-base">Semester
                <select :class="kelasInput" :value="filter.semester" @change="ganti('semester', $event)">
                    <option value="ganjil">Ganjil (Jul–Des)</option>
                    <option value="genap">Genap (Jan–Jun)</option>
                </select>
            </label>
            <label class="text-base">Tahun
                <select :class="kelasInput" :value="filter.tahun" @change="ganti('tahun', $event)">
                    <option v-for="t in [tahun - 1, tahun, tahun + 1]" :key="t" :value="t">{{ t }}</option>
                </select>
            </label>
            <button type="button" :class="kelasTombolUtama" class="col-span-2 justify-center" @click="cetak">
                <Printer class="size-5" aria-hidden="true" /> Cetak rapot
            </button>
        </div>

        <article class="rounded-2xl border border-slate-200 bg-white p-4 text-base print:border-0 print:p-0">
            <h2 class="text-center text-lg font-bold">LAPORAN HASIL BELAJAR<br />{{ lembaga }}</h2>
            <p class="mt-3">Nama: {{ murid.nama }}<br />NIS: {{ murid.nis }}<br />Kelas: {{ murid.kelas }}<br />Semester: <span class="capitalize">{{ filter.semester }}</span> {{ tahunAjaran }}</p>
            <table class="mt-3 w-full border-collapse text-center">
                <thead>
                    <tr><th class="border border-slate-400 p-2 text-left">Materi</th><th class="border border-slate-400 p-2">Harian</th><th class="border border-slate-400 p-2">Hafalan</th><th class="border border-slate-400 p-2">Ujian</th></tr>
                </thead>
                <tbody>
                    <tr v-for="b in baris" :key="b.materi">
                        <td class="border border-slate-400 p-2 text-left">{{ b.materi }}</td>
                        <td class="border border-slate-400 p-2">{{ isi(b.rata.harian) }}</td>
                        <td class="border border-slate-400 p-2">{{ isi(b.rata.hafalan) }}</td>
                        <td class="border border-slate-400 p-2">{{ isi(b.rata.ujian) }}</td>
                    </tr>
                </tbody>
            </table>
            <p class="mt-3">Kehadiran: {{ absensi.hadir }} hadir, {{ absensi.izin }} izin, {{ absensi.sakit }} sakit, {{ absensi.alpa }} alpa.</p>
            <div class="mt-8 grid grid-cols-2 text-center">
                <p>Orang tua/wali<span class="mt-16 block">(………………………)</span></p>
                <p>Guru kelas<span class="mt-16 block">{{ guru }}</span></p>
            </div>
        </article>
    </div>
</template>
