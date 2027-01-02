<script setup>
import { konfirmasi } from '../../../konfirmasi';
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Trash2, TrendingDown, TrendingUp } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import { kelasInput, kelasTombolTepi, kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    pemasukan: Array,
    pengeluaran: Array,
});

const form = useForm({ nama_kategori: '', jenis: 'pemasukan' });
const sedangUbah = ref(null); // id kategori yang sedang diubah, atau null saat menambah

const mulaiUbah = (k) => {
    sedangUbah.value = k.id;
    form.nama_kategori = k.nama_kategori;
    form.jenis = k.jenis;
    form.clearErrors();
    document.getElementById('nama_kategori')?.focus();
};

const batalUbah = () => {
    sedangUbah.value = null;
    form.reset();
    form.clearErrors();
};

const simpan = () => {
    const opsi = { preserveScroll: true, onSuccess: () => batalUbah() };

    if (sedangUbah.value) {
        form.put(`/admin/keuangan/kategori/${sedangUbah.value}`, opsi);
    } else {
        form.post('/admin/keuangan/kategori', opsi);
    }
};

const hapus = async (k) => {
    if (await konfirmasi(`Hapus kategori ${k.nama_kategori}? Tindakan ini tidak bisa dibatalkan.`)) {
        router.delete(`/admin/keuangan/kategori/${k.id}`, { preserveScroll: true });
    }
};

const daftar = computed(() => [
    { kunci: 'pemasukan', judul: 'Kategori pemasukan', ikon: TrendingUp, data: props.pemasukan },
    { kunci: 'pengeluaran', judul: 'Kategori pengeluaran', ikon: TrendingDown, data: props.pengeluaran },
]);
</script>

<template>
    <Head title="Kategori transaksi" />

    <div class="mx-auto max-w-5xl space-y-5">
        <div>
            <Link href="/admin/keuangan" :class="kelasTombolTepi">Kembali ke Keuangan</Link>
        </div>

        <form class="rounded-2xl bg-white p-5 ring-1 ring-slate-200" novalidate @submit.prevent="simpan">
            <h2 class="mb-4 text-lg font-bold text-slate-900">{{ sedangUbah ? 'Ubah kategori' : 'Tambah kategori' }}</h2>
            <div class="grid gap-4 md:grid-cols-[1fr_14rem_auto] md:items-start">
                <FormField label="Nama kategori" untuk="nama_kategori" :error="form.errors.nama_kategori" wajib>
                    <input id="nama_kategori" v-model="form.nama_kategori" type="text" maxlength="100" :class="kelasInput" />
                </FormField>
                <FormField label="Jenis" untuk="jenis" :error="form.errors.jenis" wajib>
                    <select id="jenis" v-model="form.jenis" :class="kelasInput">
                        <option value="pemasukan">Pemasukan</option>
                        <option value="pengeluaran">Pengeluaran</option>
                    </select>
                </FormField>
                <div class="flex gap-2 md:mt-7">
                    <button type="submit" :class="kelasTombolUtama" :disabled="form.processing">
                        {{ sedangUbah ? 'Simpan perubahan' : 'Tambah' }}
                    </button>
                    <button v-if="sedangUbah" type="button" :class="kelasTombolTepi" @click="batalUbah">Batal</button>
                </div>
            </div>
        </form>

        <div class="grid gap-5 md:grid-cols-2">
            <section v-for="d in daftar" :key="d.kunci" class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="mb-3 flex items-center gap-2 text-lg font-bold text-slate-900">
                    <component :is="d.ikon" class="size-5" aria-hidden="true" /> {{ d.judul }}
                </h2>
                <p v-if="d.data.length === 0" class="text-base text-slate-700">Belum ada kategori.</p>
                <ul v-else class="divide-y divide-slate-200">
                    <li v-for="k in d.data" :key="k.id" class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div>
                            <p class="text-base font-semibold text-slate-900">{{ k.nama_kategori }}</p>
                            <p class="text-base text-slate-600">{{ k.jumlah_transaksi }} transaksi</p>
                        </div>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                :class="kelasTombolTepi"
                                class="!h-11 !px-3"
                                :aria-label="`Ubah kategori ${k.nama_kategori}`"
                                @click="mulaiUbah(k)"
                            >
                                <Pencil class="size-4" aria-hidden="true" /> Ubah
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-11 items-center gap-2 rounded-lg border border-red-300 bg-white px-3 text-base font-semibold text-red-800 hover:bg-red-50"
                                :aria-label="`Hapus kategori ${k.nama_kategori}`"
                                @click="hapus(k)"
                            >
                                <Trash2 class="size-4" aria-hidden="true" /> Hapus
                            </button>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
