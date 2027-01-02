<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import TabHalaman from '../../Components/TabHalaman.vue';
import { desimal } from '../../format';
import { kelasInput } from '../../ui';
import { tabNilai } from '../../nilai';

const props = defineProps({ judul: String, kelas: String, materi: Array, filter: Object, baris: Array });
const ganti = (kunci, e) => e.target.value && router.get('/guru/nilai/laporan', { ...props.filter, [kunci]: e.target.value }, { preserveScroll: true });
</script>

<template>
    <Head title="Laporan nilai" />
    <TabHalaman :tab="tabNilai" aktif="laporan" />

    <div class="space-y-3">
        <p class="text-base font-semibold">{{ kelas }}</p>
        <div class="grid grid-cols-2 gap-3">
            <label class="text-base">Materi
                <select :class="kelasInput" :value="filter.materi_id" @change="ganti('materi_id', $event)">
                    <option v-for="m in materi" :key="m.id" :value="m.id">{{ m.nama_materi }}</option>
                </select>
            </label>
            <label class="text-base">Bulan
                <input type="month" :class="kelasInput" :value="filter.bulan" @change="ganti('bulan', $event)" />
            </label>
        </div>

        <article v-for="b in baris" :key="b.id" class="rounded-2xl border border-slate-200 bg-white p-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold">{{ b.nama }}</h2>
                <Link :href="`/guru/rapot/${b.id}`" class="flex min-h-11 items-center font-semibold text-aksen-gelap underline">Rapot</Link>
            </div>
            <dl class="grid grid-cols-3 gap-2 text-center text-base">
                <div v-for="(n, jenis) in b.rata" :key="jenis">
                    <dt class="text-slate-600 capitalize">{{ jenis }}</dt>
                    <dd class="font-bold" :class="n !== null && n < 70 ? 'text-orange-800' : ''">{{ n === null ? '–' : desimal(n) }}<span v-if="n !== null && n < 70" class="block text-sm">Perlu ulang</span></dd>
                </div>
            </dl>
        </article>
    </div>
</template>
