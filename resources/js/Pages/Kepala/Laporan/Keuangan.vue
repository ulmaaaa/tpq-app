<script setup>
import { Head } from '@inertiajs/vue3';
import { TrendingDown, TrendingUp, Wallet } from 'lucide-vue-next';
import Pagination from '../../../Components/Pagination.vue';
import PeriodeFilter from '../../../Components/PeriodeFilter.vue';
import TabLaporan from '../../../Components/TabLaporan.vue';
import { rupiah, tanggalLengkap } from '../../../format';

defineProps({
    judul: String,
    periode: Object,
    ringkasan: Object,
    perKategori: Object,
    transaksi: Object,
});
</script>

<template>
    <Head title="Laporan keuangan" />

    <div class="space-y-4">
        <TabLaporan aktif="keuangan" :periode="periode" />
        <PeriodeFilter url="/kepala/laporan" :periode="periode" />

        <p class="flex items-center gap-2 text-base text-slate-800">
            <Wallet class="size-5" aria-hidden="true" /> Saldo kas saat ini: <strong class="text-lg text-slate-900">{{ rupiah(ringkasan.saldo_kas) }}</strong>
        </p>

        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Ringkasan keuangan">
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <p class="text-base font-medium text-slate-600">Saldo awal</p>
                <p class="mt-1 text-lg font-bold text-slate-900">{{ rupiah(ringkasan.saldo_awal) }}</p>
            </div>
            <div class="rounded-2xl bg-green-50 p-4 ring-1 ring-green-200">
                <p class="flex items-center gap-1.5 text-base font-medium text-green-900"><TrendingUp class="size-5" aria-hidden="true" /> Pemasukan</p>
                <p class="mt-1 text-lg font-bold text-green-900">+ {{ rupiah(ringkasan.pemasukan) }}</p>
            </div>
            <div class="rounded-2xl bg-red-50 p-4 ring-1 ring-red-200">
                <p class="flex items-center gap-1.5 text-base font-medium text-red-900"><TrendingDown class="size-5" aria-hidden="true" /> Pengeluaran</p>
                <p class="mt-1 text-lg font-bold text-red-900">− {{ rupiah(ringkasan.pengeluaran) }}</p>
            </div>
            <div class="rounded-2xl bg-aksen-lembut p-4 ring-1 ring-slate-200">
                <p class="text-base font-medium text-slate-700">Saldo akhir</p>
                <p class="mt-1 text-lg font-bold text-aksen-gelap">{{ rupiah(ringkasan.saldo_akhir) }}</p>
            </div>
        </section>

        <section class="grid gap-3 md:grid-cols-2" aria-label="Rincian per kategori">
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <h2 class="mb-2 text-lg font-bold text-slate-900">Pemasukan per kategori</h2>
                <p v-if="perKategori.pemasukan.length === 0" class="text-base text-slate-700">Belum ada pemasukan pada periode ini.</p>
                <ul v-else class="divide-y divide-slate-200">
                    <li v-for="k in perKategori.pemasukan" :key="k.id" class="flex items-center justify-between gap-3 py-2 text-base">
                        <span class="text-slate-900">{{ k.nama }} <span class="text-slate-600">({{ k.jumlah }}×)</span></span>
                        <span class="font-semibold whitespace-nowrap text-green-900">+ {{ rupiah(k.total) }}</span>
                    </li>
                </ul>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <h2 class="mb-2 text-lg font-bold text-slate-900">Pengeluaran per kategori</h2>
                <p v-if="perKategori.pengeluaran.length === 0" class="text-base text-slate-700">Belum ada pengeluaran pada periode ini.</p>
                <ul v-else class="divide-y divide-slate-200">
                    <li v-for="k in perKategori.pengeluaran" :key="k.id" class="flex items-center justify-between gap-3 py-2 text-base">
                        <span class="text-slate-900">{{ k.nama }} <span class="text-slate-600">({{ k.jumlah }}×)</span></span>
                        <span class="font-semibold whitespace-nowrap text-red-900">− {{ rupiah(k.total) }}</span>
                    </li>
                </ul>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-4 ring-1 ring-slate-200" aria-labelledby="judul-riwayat">
            <h2 id="judul-riwayat" class="mb-2 text-lg font-bold text-slate-900">Riwayat transaksi</h2>
            <p v-if="transaksi.data.length === 0" class="text-base text-slate-700">Tidak ada transaksi pada periode ini.</p>
            <ul v-else class="divide-y divide-slate-200">
                <li v-for="t in transaksi.data" :key="t.id" class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <div class="min-w-0">
                        <p class="text-base font-semibold text-slate-900">{{ t.kategori }}</p>
                        <p class="text-base text-slate-600">{{ tanggalLengkap(t.tanggal) }}<span v-if="t.keterangan"> · {{ t.keterangan }}</span></p>
                    </div>
                    <p class="flex items-center gap-1.5 text-base font-bold whitespace-nowrap" :class="t.jenis === 'pemasukan' ? 'text-green-900' : 'text-red-900'">
                        <component :is="t.jenis === 'pemasukan' ? TrendingUp : TrendingDown" class="size-5" aria-hidden="true" />
                        {{ t.jenis === 'pemasukan' ? '+' : '−' }} {{ rupiah(t.nominal) }}
                    </p>
                </li>
            </ul>
            <Pagination :data="transaksi" />
        </section>
    </div>
</template>
