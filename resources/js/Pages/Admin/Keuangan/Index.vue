<script setup>
import { konfirmasi } from '../../../konfirmasi';
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Tags, Trash2, TrendingDown, TrendingUp, Wallet } from 'lucide-vue-next';
import PeriodeFilter from '../../../Components/PeriodeFilter.vue';
import Pagination from '../../../Components/Pagination.vue';
import { rupiah, tanggalLengkap } from '../../../format';
import { kelasInput, kelasTombolTepi, kelasTombolUtama, tautanDari } from '../../../ui';

const props = defineProps({
    judul: String,
    periode: Object,
    ringkasan: Object,
    perKategori: Object,
    transaksi: Object,
    filter: Object,
    daftarKategori: Array,
});

const page = usePage();

const jenis = ref(props.filter.jenis ?? '');
const kategori = ref(props.filter.kategori ?? '');
const q = ref(props.filter.q ?? '');
let pewaktu = null;

// Parameter periode selalu ikut agar saringan tidak mengubah periode yang sedang dilihat.
const parameterPeriode = () => ({
    periode: props.periode.kunci,
    ...(props.periode.kunci === 'kustom' ? { dari: props.periode.dari, sampai: props.periode.sampai } : {}),
});

const kirim = () => {
    router.get(
        '/admin/keuangan',
        { ...parameterPeriode(), jenis: jenis.value || undefined, kategori: kategori.value || undefined, q: q.value || undefined },
        { preserveState: true, replace: true, preserveScroll: true },
    );
};

const cari = () => {
    clearTimeout(pewaktu);
    pewaktu = setTimeout(kirim, 300);
};

// Parameter selain periode yang dipertahankan oleh PeriodeFilter.
const extra = computed(() => ({ jenis: jenis.value || undefined, kategori: kategori.value || undefined, q: q.value || undefined }));

// Daftar kategori pada saringan mengikuti jenis yang dipilih.
const kategoriTampil = computed(() =>
    props.daftarKategori.filter((k) => !jenis.value || k.jenis === jenis.value),
);

const gantiJenis = () => {
    if (kategori.value && !kategoriTampil.value.some((k) => String(k.id) === String(kategori.value))) {
        kategori.value = '';
    }
    kirim();
};

const hapus = async (t) => {
    const pesan = `Hapus transaksi ${t.kategori} sebesar ${rupiah(t.nominal)} tanggal ${tanggalLengkap(t.tanggal)}? Tindakan ini tidak bisa dibatalkan.`;
    if (await konfirmasi(pesan)) {
        router.delete(`/admin/keuangan/transaksi/${t.id}`, { preserveScroll: true });
    }
};

onBeforeUnmount(() => clearTimeout(pewaktu));
</script>

<template>
    <Head title="Keuangan" />

    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="flex items-center gap-2 text-base text-slate-800">
                <Wallet class="size-5" aria-hidden="true" />
                Saldo kas saat ini: <strong class="text-lg text-slate-900">{{ rupiah(ringkasan.saldo_kas) }}</strong>
            </p>
            <div class="flex flex-wrap gap-3">
                <Link href="/admin/keuangan/kategori" :class="kelasTombolTepi">
                    <Tags class="size-5" aria-hidden="true" /> Kelola kategori
                </Link>
                <Link :href="tautanDari('/admin/keuangan/transaksi/tambah', page.url)" :class="kelasTombolUtama">
                    <Plus class="size-5" aria-hidden="true" /> Catat transaksi
                </Link>
            </div>
        </div>

        <PeriodeFilter url="/admin/keuangan" :periode="periode" :extra="extra" />

        <!-- Ringkasan periode -->
        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan periode">
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <p class="text-base font-medium text-slate-600">Saldo awal</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ rupiah(ringkasan.saldo_awal) }}</p>
            </div>
            <div class="rounded-2xl bg-green-50 p-4 ring-1 ring-green-200">
                <p class="flex items-center gap-1.5 text-base font-medium text-green-900">
                    <TrendingUp class="size-5" aria-hidden="true" /> Pemasukan
                </p>
                <p class="mt-1 text-xl font-bold text-green-900">+ {{ rupiah(ringkasan.pemasukan) }}</p>
            </div>
            <div class="rounded-2xl bg-red-50 p-4 ring-1 ring-red-200">
                <p class="flex items-center gap-1.5 text-base font-medium text-red-900">
                    <TrendingDown class="size-5" aria-hidden="true" /> Pengeluaran
                </p>
                <p class="mt-1 text-xl font-bold text-red-900">− {{ rupiah(ringkasan.pengeluaran) }}</p>
            </div>
            <div class="rounded-2xl bg-aksen-lembut p-4 ring-1 ring-slate-200">
                <p class="text-base font-medium text-slate-700">Saldo akhir</p>
                <p class="mt-1 text-xl font-bold text-aksen-gelap">{{ rupiah(ringkasan.saldo_akhir) }}</p>
            </div>
        </section>

        <!-- Rincian per kategori -->
        <section class="grid gap-4 md:grid-cols-2" aria-label="Rincian per kategori">
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <h2 class="mb-2 text-lg font-bold text-slate-900">Pemasukan per kategori</h2>
                <p v-if="perKategori.pemasukan.length === 0" class="text-base text-slate-700">Belum ada pemasukan pada periode ini.</p>
                <ul v-else class="divide-y divide-slate-200">
                    <li v-for="k in perKategori.pemasukan" :key="k.id" class="flex items-center justify-between gap-3 py-2 text-base">
                        <span class="text-slate-900">{{ k.nama }} <span class="text-slate-600">({{ k.jumlah }}×)</span></span>
                        <span class="font-semibold text-green-900">+ {{ rupiah(k.total) }}</span>
                    </li>
                </ul>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <h2 class="mb-2 text-lg font-bold text-slate-900">Pengeluaran per kategori</h2>
                <p v-if="perKategori.pengeluaran.length === 0" class="text-base text-slate-700">Belum ada pengeluaran pada periode ini.</p>
                <ul v-else class="divide-y divide-slate-200">
                    <li v-for="k in perKategori.pengeluaran" :key="k.id" class="flex items-center justify-between gap-3 py-2 text-base">
                        <span class="text-slate-900">{{ k.nama }} <span class="text-slate-600">({{ k.jumlah }}×)</span></span>
                        <span class="font-semibold text-red-900">− {{ rupiah(k.total) }}</span>
                    </li>
                </ul>
            </div>
        </section>

        <!-- Riwayat -->
        <section class="space-y-3" aria-label="Riwayat transaksi">
            <h2 class="text-lg font-bold text-slate-900">Riwayat transaksi</h2>

            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-56 flex-1">
                    <label for="cari" class="mb-1 block text-base font-medium text-slate-800">Cari</label>
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                        <input id="cari" v-model="q" type="search" placeholder="Keterangan atau kategori" :class="[kelasInput, 'pl-10']" @input="cari" />
                    </div>
                </div>
                <div>
                    <label for="filter-jenis" class="mb-1 block text-base font-medium text-slate-800">Jenis</label>
                    <select id="filter-jenis" v-model="jenis" :class="kelasInput" @change="gantiJenis">
                        <option value="">Semua jenis</option>
                        <option value="pemasukan">Pemasukan</option>
                        <option value="pengeluaran">Pengeluaran</option>
                    </select>
                </div>
                <div>
                    <label for="filter-kategori" class="mb-1 block text-base font-medium text-slate-800">Kategori</label>
                    <select id="filter-kategori" v-model="kategori" :class="kelasInput" @change="kirim">
                        <option value="">Semua kategori</option>
                        <option v-for="k in kategoriTampil" :key="k.id" :value="String(k.id)">{{ k.nama_kategori }}</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200">
                <table class="w-full min-w-[820px] text-left text-base">
                    <caption class="sr-only">Riwayat transaksi keuangan</caption>
                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Kategori</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Keterangan</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Nominal</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="t in transaksi.data" :key="t.id">
                            <td class="px-4 py-3 whitespace-nowrap">{{ tanggalLengkap(t.tanggal) }}</td>
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-900">{{ t.kategori }}</span>
                                <span class="block text-slate-600">{{ t.jenis === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran' }}</span>
                            </td>
                            <td class="px-4 py-3">{{ t.keterangan ?? '–' }}</td>
                            <td
                                class="px-4 py-3 text-right font-bold whitespace-nowrap"
                                :class="t.jenis === 'pemasukan' ? 'text-green-900' : 'text-red-900'"
                            >
                                {{ t.jenis === 'pemasukan' ? '+' : '−' }} {{ rupiah(t.nominal) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <Link
                                        :href="tautanDari(`/admin/keuangan/transaksi/${t.id}/ubah`, page.url)"
                                        :class="kelasTombolTepi"
                                        class="!h-11 !px-3"
                                        :aria-label="`Ubah transaksi ${t.kategori} ${rupiah(t.nominal)}`"
                                    >
                                        <Pencil class="size-4" aria-hidden="true" /> Ubah
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex h-11 items-center gap-2 rounded-lg border border-red-300 bg-white px-3 text-base font-semibold text-red-800 hover:bg-red-50"
                                        :aria-label="`Hapus transaksi ${t.kategori} ${rupiah(t.nominal)}`"
                                        @click="hapus(t)"
                                    >
                                        <Trash2 class="size-4" aria-hidden="true" /> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="transaksi.data.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-base text-slate-700">
                                Tidak ada transaksi pada periode dan saringan ini. Ganti periode di atas, atau tekan Catat transaksi.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :data="transaksi" />
        </section>
    </div>
</template>
