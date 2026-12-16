<script setup>
import { Head } from '@inertiajs/vue3';
import Pagination from '../../../Components/Pagination.vue';
import PeriodeFilter from '../../../Components/PeriodeFilter.vue';
import TabLaporan from '../../../Components/TabLaporan.vue';
import { rupiah, tanggalLengkap } from '../../../format';

defineProps({
    judul: String,
    periode: Object,
    ringkasan: Object,
    perProduk: Array,
    riwayat: Object,
});
</script>

<template>
    <Head title="Laporan penjualan" />

    <div class="space-y-4">
        <TabLaporan aktif="penjualan" :periode="periode" />
        <PeriodeFilter url="/kepala/laporan/penjualan" :periode="periode" />

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-3" aria-label="Ringkasan penjualan">
            <div class="rounded-2xl bg-aksen-lembut p-4 ring-1 ring-slate-200">
                <p class="text-base font-medium text-slate-700">Total penjualan</p>
                <p class="mt-1 text-xl font-bold text-aksen-gelap">{{ rupiah(ringkasan.total) }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <p class="text-base font-medium text-slate-600">Jumlah transaksi</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ ringkasan.jumlah_transaksi }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <p class="text-base font-medium text-slate-600">Barang terjual</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ ringkasan.barang_terjual }} buah</p>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-4 ring-1 ring-slate-200" aria-labelledby="judul-produk">
            <h2 id="judul-produk" class="mb-2 text-lg font-bold text-slate-900">Penjualan per produk</h2>
            <p v-if="perProduk.length === 0" class="text-base text-slate-700">Belum ada penjualan pada periode ini.</p>
            <ul v-else class="divide-y divide-slate-200">
                <li v-for="p in perProduk" :key="p.id" class="flex flex-wrap items-center justify-between gap-3 py-2 text-base">
                    <span class="text-slate-900">{{ p.nama }} <span class="text-slate-600">({{ p.jumlah }} terjual)</span></span>
                    <span class="font-semibold whitespace-nowrap text-slate-900">{{ rupiah(p.total) }}</span>
                </li>
            </ul>
        </section>

        <section class="rounded-2xl bg-white p-4 ring-1 ring-slate-200" aria-labelledby="judul-riwayat">
            <h2 id="judul-riwayat" class="mb-2 text-lg font-bold text-slate-900">Riwayat penjualan</h2>
            <p v-if="riwayat.data.length === 0" class="text-base text-slate-700">Tidak ada penjualan pada periode ini.</p>
            <ul v-else class="divide-y divide-slate-200">
                <li v-for="p in riwayat.data" :key="p.id" class="py-3">
                    <p class="flex flex-wrap items-center justify-between gap-2 text-base">
                        <span class="font-semibold text-slate-900">{{ p.nama_pembeli ?? 'Tanpa nama' }}</span>
                        <span class="font-bold whitespace-nowrap text-slate-900">{{ rupiah(p.total) }}</span>
                    </p>
                    <p class="text-base text-slate-600">{{ tanggalLengkap(p.tanggal) }}</p>
                    <p class="text-base text-slate-800">{{ p.barang }}</p>
                </li>
            </ul>
            <Pagination :data="riwayat" />
        </section>
    </div>
</template>
