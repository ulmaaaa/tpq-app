<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CircleCheck, TrendingDown, TrendingUp } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import { rupiah } from '../../../format';
import { bacaDari, kelasInput, kelasTombolTepi, kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    transaksi: Object,
    daftarKategori: Array,
    hariIni: String,
});

const page = usePage();
const ubah = computed(() => !!props.transaksi);
const t = props.transaksi;

const form = useForm({
    jenis: t?.jenis ?? 'pemasukan', // hanya untuk menyaring kategori, tidak dikirim
    kategori_id: t?.kategori_id ?? '',
    tanggal: t?.tanggal ?? props.hariIni,
    nominal: t ? String(t.nominal) : '',
    keterangan: t?.keterangan ?? '',
});

const pilihanJenis = [
    { nilai: 'pemasukan', label: 'Pemasukan', ikon: TrendingUp },
    { nilai: 'pengeluaran', label: 'Pengeluaran', ikon: TrendingDown },
];

const kategoriTampil = computed(() => props.daftarKategori.filter((k) => k.jenis === form.jenis));

const pilihJenis = (nilai) => {
    form.jenis = nilai;
    // Kategori yang tidak cocok dengan jenis baru dikosongkan.
    if (!kategoriTampil.value.some((k) => k.id === form.kategori_id)) {
        form.kategori_id = '';
    }
};

// Ketik angka saja; titik, spasi, atau "Rp" yang ikut terketik diabaikan.
const nominalAngka = computed(() => Number(String(form.nominal).replace(/\D/g, '')));

const simpan = () => {
    form.transform((d) => ({
        kategori_id: d.kategori_id,
        tanggal: d.tanggal,
        nominal: nominalAngka.value,
        keterangan: d.keterangan,
    }));

    if (ubah.value) {
        form.put(`/admin/keuangan/transaksi/${t.id}`);
    } else {
        form.post('/admin/keuangan/transaksi');
    }
};

const batal = computed(() => bacaDari(page.url) ?? '/admin/keuangan');
const adaGalat = computed(() => Object.keys(form.errors).length > 0);
</script>

<template>
    <Head :title="judul" />

    <form class="mx-auto max-w-2xl space-y-5" novalidate @submit.prevent="simpan">
        <p class="text-base text-slate-700">Kolom bertanda <span class="font-semibold">*</span> wajib diisi.</p>

        <div v-if="adaGalat" role="alert" class="rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
            Ada isian yang perlu diperbaiki. Lihat pesan merah di bawah kolom yang bersangkutan.
        </div>

        <section class="space-y-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div>
                <p class="mb-1 text-base font-medium text-slate-800">Jenis transaksi <span class="text-red-800" aria-hidden="true">*</span></p>
                <div role="radiogroup" aria-label="Jenis transaksi" class="grid grid-cols-2 gap-3">
                    <button
                        v-for="p in pilihanJenis"
                        :key="p.nilai"
                        type="button"
                        role="radio"
                        :aria-checked="form.jenis === p.nilai"
                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-lg border-2 px-4 text-base font-semibold"
                        :class="form.jenis === p.nilai
                            ? 'border-aksen-gelap bg-aksen-lembut text-aksen-gelap'
                            : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50'"
                        @click="pilihJenis(p.nilai)"
                    >
                        <CircleCheck v-if="form.jenis === p.nilai" class="size-5" aria-hidden="true" />
                        <component :is="p.ikon" v-else class="size-5" aria-hidden="true" />
                        {{ p.label }}
                    </button>
                </div>
            </div>

            <FormField label="Kategori" untuk="kategori_id" :error="form.errors.kategori_id" wajib>
                <select id="kategori_id" v-model="form.kategori_id" :class="kelasInput">
                    <option value="" disabled>Pilih kategori {{ form.jenis }}</option>
                    <option v-for="k in kategoriTampil" :key="k.id" :value="k.id">{{ k.nama_kategori }}</option>
                </select>
            </FormField>

            <div class="grid gap-4 md:grid-cols-2">
                <FormField label="Tanggal" untuk="tanggal" :error="form.errors.tanggal" wajib>
                    <input id="tanggal" v-model="form.tanggal" type="date" :max="hariIni" :class="kelasInput" />
                </FormField>

                <FormField
                    label="Nominal (rupiah)"
                    untuk="nominal"
                    :error="form.errors.nominal"
                    :hint="nominalAngka > 0 ? `Terbaca: ${rupiah(nominalAngka)}` : 'Ketik angka saja, contoh: 150000.'"
                    wajib
                >
                    <input id="nominal" v-model="form.nominal" type="text" inputmode="numeric" autocomplete="off" :class="kelasInput" />
                </FormField>
            </div>

            <FormField label="Keterangan" untuk="keterangan" :error="form.errors.keterangan" hint="Boleh dikosongkan.">
                <input id="keterangan" v-model="form.keterangan" type="text" maxlength="255" :class="kelasInput" />
            </FormField>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <Link :href="batal" :class="kelasTombolTepi">Batal</Link>
            <button type="submit" :class="kelasTombolUtama" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan…' : ubah ? 'Simpan perubahan' : 'Simpan transaksi' }}
            </button>
        </div>
    </form>
</template>
