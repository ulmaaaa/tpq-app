<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Eye, Plus, Search } from 'lucide-vue-next';
import Pagination from '../../../Components/Pagination.vue';
import PeriodeFilter from '../../../Components/PeriodeFilter.vue';
import TabHalaman from '../../../Components/TabHalaman.vue';
import { rupiah, tanggalLengkap } from '../../../format';
import { kelasInput, kelasTombolTepi, kelasTombolUtama, tautanDari } from '../../../ui';

const props = defineProps({
    judul: String,
    periode: Object,
    ringkasan: Object,
    perProduk: Array,
    riwayat: Object,
    filter: Object,
});

const page = usePage();
const tab = [
    { kunci: 'penjualan', label: 'Penjualan', href: '/admin/penjualan' },
    { kunci: 'produk', label: 'Produk dan stok', href: '/admin/penjualan/produk' },
];

const q = ref(props.filter.q ?? '');
let pewaktu = null;

const parameterPeriode = () => ({
    periode: props.periode.kunci,
    ...(props.periode.kunci === 'kustom' ? { dari: props.periode.dari, sampai: props.periode.sampai } : {}),
});

const kirim = () => {
    router.get('/admin/penjualan', { ...parameterPeriode(), q: q.value || undefined }, { preserveState: true, replace: true, preserveScroll: true });
};

const cari = () => {
    clearTimeout(pewaktu);
    pewaktu = setTimeout(kirim, 300);
};

const extra = computed(() => ({ q: q.value || undefined }));

onBeforeUnmount(() => clearTimeout(pewaktu));
</script>

<template>
    <Head title="Penjualan" />

    <div>
        <TabHalaman :tab="tab" aktif="penjualan" label="Penjualan dan produk" />

        <div class="space-y-5">
            <div class="flex justify-end">
                <Link :href="tautanDari('/admin/penjualan/catat', page.url)" :class="kelasTombolUtama">
                    <Plus class="size-5" aria-hidden="true" /> Catat penjualan
                </Link>
            </div>

            <PeriodeFilter url="/admin/penjualan" :periode="periode" :extra="extra" />

            <section class="grid gap-3 sm:grid-cols-3" aria-label="Ringkasan penjualan">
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
                        <span class="font-semibold text-slate-900">{{ rupiah(p.total) }}</span>
                    </li>
                </ul>
            </section>

            <section class="space-y-3" aria-label="Riwayat penjualan">
                <h2 class="text-lg font-bold text-slate-900">Riwayat penjualan</h2>

                <div class="max-w-md">
                    <label for="cari" class="mb-1 block text-base font-medium text-slate-800">Cari</label>
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                        <input id="cari" v-model="q" type="search" placeholder="Nama pembeli atau nama barang" :class="[kelasInput, 'pl-10']" @input="cari" />
                    </div>
                </div>

                <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200">
                    <table class="w-full min-w-[760px] text-left text-base">
                        <caption class="sr-only">Riwayat penjualan</caption>
                        <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Pembeli</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Barang</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Total</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="p in riwayat.data" :key="p.id">
                                <td class="px-4 py-3 whitespace-nowrap">{{ tanggalLengkap(p.tanggal) }}</td>
                                <td class="px-4 py-3">{{ p.nama_pembeli ?? 'Tanpa nama' }}</td>
                                <td class="px-4 py-3">{{ p.barang }}</td>
                                <td class="px-4 py-3 text-right font-bold whitespace-nowrap text-slate-900">{{ rupiah(p.total) }}</td>
                                <td class="px-4 py-3">
                                    <Link
                                        :href="tautanDari(`/admin/penjualan/${p.id}`, page.url)"
                                        :class="kelasTombolTepi"
                                        class="!h-11 !px-3"
                                        :aria-label="`Lihat detail penjualan ${tanggalLengkap(p.tanggal)} ${rupiah(p.total)}`"
                                    >
                                        <Eye class="size-4" aria-hidden="true" /> Detail
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="riwayat.data.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-base text-slate-700">
                                    Tidak ada penjualan pada periode ini. Ganti periode di atas, atau tekan Catat penjualan.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :data="riwayat" />
            </section>
        </div>
    </div>
</template>
