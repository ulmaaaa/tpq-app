<script setup>
import { konfirmasi } from '../../../konfirmasi';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Undo2 } from 'lucide-vue-next';
import TombolKembali from '../../../Components/TombolKembali.vue';
import { rupiah, tanggalPanjang } from '../../../format';
import { kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    penjualan: Object,
});

const batalkan = async () => {
    const pesan = `Batalkan penjualan ${tanggalPanjang(props.penjualan.tanggal)} senilai ${rupiah(props.penjualan.total)}? Stok barang akan dikembalikan dan data penjualan ini dihapus. Tindakan ini tidak bisa dibatalkan.`;

    if (await konfirmasi(pesan, { judul: 'Batalkan penjualan?', ya: 'Ya, batalkan', tidak: 'Kembali' })) {
        router.delete(`/admin/penjualan/${props.penjualan.id}`);
    }
};
</script>

<template>
    <Head title="Detail penjualan" />

    <div class="mx-auto max-w-3xl space-y-5">
        <section class="flex flex-wrap items-start justify-between gap-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">{{ penjualan.nama_pembeli ?? 'Pembeli tanpa nama' }}</h2>
                <p class="mt-1 text-base text-slate-700">{{ tanggalPanjang(penjualan.tanggal) }}</p>
                <p class="text-base text-slate-600">Dicatat oleh {{ penjualan.pencatat }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <TombolKembali fallback="/admin/penjualan" />
                <Link href="/admin/penjualan/catat" :class="kelasTombolUtama">
                    <Plus class="size-5" aria-hidden="true" /> Catat penjualan lagi
                </Link>
            </div>
        </section>

        <section class="overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200">
            <table class="w-full min-w-[520px] text-left text-base">
                <caption class="sr-only">Barang yang dijual</caption>
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Barang</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Jumlah</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Harga satuan</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <tr v-for="i in penjualan.items" :key="i.id">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ i.nama }}</td>
                        <td class="px-4 py-3 text-right">{{ i.jumlah }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ rupiah(i.harga_satuan) }}</td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">{{ rupiah(i.subtotal) }}</td>
                    </tr>
                </tbody>
                <tfoot class="border-t-2 border-slate-300 bg-aksen-lembut">
                    <tr>
                        <th scope="row" colspan="3" class="px-4 py-3 text-right text-lg font-bold text-slate-900">Total</th>
                        <td class="px-4 py-3 text-right text-lg font-bold whitespace-nowrap text-aksen-gelap">{{ rupiah(penjualan.total) }}</td>
                    </tr>
                </tfoot>
            </table>
        </section>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h3 class="text-lg font-bold text-slate-900">Salah catat?</h3>
            <p class="mt-1 text-base text-slate-700">
                Batalkan penjualan ini untuk mengembalikan stok barang, lalu catat ulang dengan data yang benar.
            </p>
            <button
                type="button"
                class="mt-3 inline-flex h-12 items-center gap-2 rounded-lg border border-red-300 bg-white px-5 text-base font-semibold text-red-800 hover:bg-red-50"
                @click="batalkan"
            >
                <Undo2 class="size-5" aria-hidden="true" /> Batalkan penjualan
            </button>
        </section>
    </div>
</template>
