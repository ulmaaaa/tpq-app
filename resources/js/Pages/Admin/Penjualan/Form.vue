<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CircleAlert, Plus, Trash2 } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import { rupiah } from '../../../format';
import { bacaDari, kelasInput, kelasTombolTepi, kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    hariIni: String,
    produk: Array,
});

const page = usePage();

const form = useForm({ tanggal: props.hariIni, nama_pembeli: '' });
const baris = reactive([{ produk_id: '', jumlah: 1 }]);

const dataProduk = (id) => props.produk.find((p) => p.id === id) ?? null;
const harga = (b) => dataProduk(b.produk_id)?.harga ?? 0;
const jumlahAngka = (b) => Number(b.jumlah);
const subtotal = (b) => (Number.isInteger(jumlahAngka(b)) && jumlahAngka(b) > 0 ? jumlahAngka(b) * harga(b) : 0);
const total = computed(() => baris.reduce((jumlah, b) => jumlah + subtotal(b), 0));

// Barang yang sudah dipilih pada baris lain tidak bisa dipilih lagi.
const sudahDipakai = (id, b) => baris.some((x) => x !== b && x.produk_id === id);

// Peringatan stok langsung di baris (server tetap memeriksa ulang saat menyimpan).
const peringatan = (b) => {
    const p = dataProduk(b.produk_id);
    if (!p) return '';
    if (!Number.isInteger(jumlahAngka(b)) || jumlahAngka(b) < 1) return 'Jumlah minimal 1. Hapus baris ini bila barangnya tidak jadi dijual.';
    if (jumlahAngka(b) > p.stok) return `Stok ${p.nama_produk} tinggal ${p.stok}. Kurangi jumlah, atau tambah stok produk ini dulu.`;
    return '';
};

const tambahBaris = () => baris.push({ produk_id: '', jumlah: 1 });
const hapusBaris = (i) => {
    if (baris.length > 1) baris.splice(i, 1);
};

const pesanLokal = ref('');

const galatBaris = (i, kolom) => form.errors[`items.${i}.${kolom}`] ?? '';

const simpan = () => {
    if (baris.some((b) => !b.produk_id)) {
        pesanLokal.value = 'Ada baris yang belum dipilih barangnya. Pilih barang, atau hapus baris kosong itu.';
        return;
    }

    const bermasalah = baris.find((b) => peringatan(b));
    if (bermasalah) {
        pesanLokal.value = peringatan(bermasalah);
        return;
    }

    pesanLokal.value = '';
    form.transform((d) => ({
        ...d,
        items: baris.map((b) => ({ produk_id: b.produk_id, jumlah: Number(b.jumlah) })),
    }));
    form.post('/admin/penjualan', { preserveScroll: 'errors' });
};

const batal = computed(() => bacaDari(page.url) ?? '/admin/penjualan');
const galatUmum = computed(() => pesanLokal.value || form.errors.items || form.errors.tanggal || form.errors.nama_pembeli || '');
</script>

<template>
    <Head :title="judul" />

    <form class="mx-auto max-w-3xl space-y-5" novalidate @submit.prevent="simpan">
        <div v-if="galatUmum" role="alert" class="flex items-start gap-2 rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
            <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <p>{{ galatUmum }}</p>
        </div>

        <section class="grid gap-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200 md:grid-cols-2">
            <FormField label="Tanggal" untuk="tanggal" :error="form.errors.tanggal" wajib>
                <input id="tanggal" v-model="form.tanggal" type="date" :max="hariIni" :class="kelasInput" />
            </FormField>
            <FormField label="Nama pembeli" untuk="nama_pembeli" :error="form.errors.nama_pembeli" hint="Boleh dikosongkan.">
                <input id="nama_pembeli" v-model="form.nama_pembeli" type="text" maxlength="100" :class="kelasInput" />
            </FormField>
        </section>

        <section class="space-y-3" aria-label="Barang yang dijual">
            <h2 class="text-lg font-bold text-slate-900">Barang yang dijual</h2>

            <div v-for="(b, i) in baris" :key="i" class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <div class="grid gap-3 md:grid-cols-[1fr_8rem_auto] md:items-end">
                    <FormField :label="`Barang ${i + 1}`" :untuk="`produk-${i}`" :error="galatBaris(i, 'produk_id')">
                        <select :id="`produk-${i}`" v-model="b.produk_id" :class="kelasInput">
                            <option value="" disabled>Pilih barang</option>
                            <option v-for="p in produk" :key="p.id" :value="p.id" :disabled="p.stok <= 0 || sudahDipakai(p.id, b)">
                                {{ p.nama_produk }} – {{ rupiah(p.harga) }} (stok {{ p.stok }}){{ p.stok <= 0 ? ' – habis' : '' }}
                            </option>
                        </select>
                    </FormField>
                    <FormField label="Jumlah" :untuk="`jumlah-${i}`" :error="galatBaris(i, 'jumlah')">
                        <input :id="`jumlah-${i}`" v-model="b.jumlah" type="number" min="1" step="1" inputmode="numeric" :class="kelasInput" />
                    </FormField>
                    <button
                        type="button"
                        class="inline-flex h-12 items-center justify-center gap-2 rounded-lg border border-red-300 bg-white px-4 text-base font-semibold text-red-800 hover:bg-red-50 disabled:opacity-50"
                        :disabled="baris.length === 1"
                        :aria-label="`Hapus baris barang ${i + 1}`"
                        @click="hapusBaris(i)"
                    >
                        <Trash2 class="size-5" aria-hidden="true" /> Hapus
                    </button>
                </div>

                <p v-if="peringatan(b) && b.produk_id" class="mt-2 flex items-start gap-1.5 text-base text-amber-900">
                    <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                    {{ peringatan(b) }}
                </p>
                <p v-if="b.produk_id" class="mt-2 text-base text-slate-700">
                    {{ jumlahAngka(b) > 0 ? jumlahAngka(b) : 0 }} × {{ rupiah(harga(b)) }} =
                    <strong class="text-slate-900">{{ rupiah(subtotal(b)) }}</strong>
                </p>
            </div>

            <button type="button" :class="kelasTombolTepi" @click="tambahBaris">
                <Plus class="size-5" aria-hidden="true" /> Tambah barang
            </button>
        </section>

        <section class="flex items-center justify-between gap-3 rounded-2xl bg-aksen-lembut p-5 ring-1 ring-slate-200">
            <span class="text-lg font-bold text-slate-900">Total</span>
            <span class="text-2xl font-bold text-aksen-gelap">{{ rupiah(total) }}</span>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <Link :href="batal" :class="kelasTombolTepi">Batal</Link>
            <button type="submit" :class="kelasTombolUtama" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan…' : 'Simpan penjualan' }}
            </button>
        </div>
    </form>
</template>
