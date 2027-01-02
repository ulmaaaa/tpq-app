<script setup>
import { konfirmasi } from '../../../konfirmasi';
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { CircleCheck, CircleX, Pencil, Trash2, TriangleAlert } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import TabHalaman from '../../../Components/TabHalaman.vue';
import { rupiah } from '../../../format';
import { kelasInput, kelasTombolTepi, kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    produk: Array,
    batasMenipis: { type: Number, default: 5 },
});

const tab = [
    { kunci: 'penjualan', label: 'Penjualan', href: '/admin/penjualan' },
    { kunci: 'produk', label: 'Produk dan stok', href: '/admin/penjualan/produk' },
];

const form = useForm({ nama_produk: '', harga: '', stok: '' });
const sedangUbah = ref(null);

// Status stok selalu ikon + teks.
const statusStok = (stok) => {
    if (stok <= 0) return { label: 'Habis', ikon: CircleX, kelas: 'bg-red-100 text-red-900' };
    if (stok <= props.batasMenipis) return { label: 'Menipis', ikon: TriangleAlert, kelas: 'bg-amber-100 text-amber-900' };
    return { label: 'Tersedia', ikon: CircleCheck, kelas: 'bg-green-100 text-green-900' };
};

const angka = (nilai) => Number(String(nilai).replace(/\D/g, ''));

const mulaiUbah = (p) => {
    sedangUbah.value = p.id;
    form.nama_produk = p.nama_produk;
    form.harga = String(p.harga);
    form.stok = String(p.stok);
    form.clearErrors();
    document.getElementById('nama_produk')?.focus();
};

const batalUbah = () => {
    sedangUbah.value = null;
    form.reset();
    form.clearErrors();
};

const simpan = () => {
    // Titik, spasi, atau "Rp" yang ikut terketik diabaikan; kolom kosong menjadi 0 agar server memberi pesan yang jelas.
    form.transform((d) => ({ nama_produk: d.nama_produk, harga: angka(d.harga), stok: angka(d.stok) }));

    const opsi = { preserveScroll: true, onSuccess: () => batalUbah() };

    if (sedangUbah.value) {
        form.put(`/admin/penjualan/produk/${sedangUbah.value}`, opsi);
    } else {
        form.post('/admin/penjualan/produk', opsi);
    }
};

const hapus = async (p) => {
    if (await konfirmasi(`Hapus produk ${p.nama_produk}? Tindakan ini tidak bisa dibatalkan.`)) {
        router.delete(`/admin/penjualan/produk/${p.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Produk dan stok" />

    <div>
        <TabHalaman :tab="tab" aktif="produk" label="Penjualan dan produk" />

        <div class="space-y-5">
            <form class="rounded-2xl bg-white p-5 ring-1 ring-slate-200" novalidate @submit.prevent="simpan">
                <h2 class="mb-4 text-lg font-bold text-slate-900">{{ sedangUbah ? 'Ubah produk' : 'Tambah produk' }}</h2>
                <div class="grid gap-4 md:grid-cols-[1fr_12rem_10rem_auto] md:items-start">
                    <FormField label="Nama produk" untuk="nama_produk" :error="form.errors.nama_produk" wajib>
                        <input id="nama_produk" v-model="form.nama_produk" type="text" maxlength="100" :class="kelasInput" />
                    </FormField>
                    <FormField label="Harga satuan (Rp)" untuk="harga" :error="form.errors.harga" wajib>
                        <input id="harga" v-model="form.harga" type="text" inputmode="numeric" autocomplete="off" :class="kelasInput" />
                    </FormField>
                    <FormField label="Stok" untuk="stok" :error="form.errors.stok" wajib>
                        <input id="stok" v-model="form.stok" type="text" inputmode="numeric" autocomplete="off" :class="kelasInput" />
                    </FormField>
                    <div class="flex gap-2 md:mt-7">
                        <button type="submit" :class="kelasTombolUtama" :disabled="form.processing">
                            {{ sedangUbah ? 'Simpan perubahan' : 'Tambah' }}
                        </button>
                        <button v-if="sedangUbah" type="button" :class="kelasTombolTepi" @click="batalUbah">Batal</button>
                    </div>
                </div>
                <p v-if="sedangUbah" class="mt-3 text-base text-slate-700">
                    Mengubah stok di sini mengganti jumlahnya dengan angka yang Anda ketik (misalnya setelah barang baru datang).
                </p>
            </form>

            <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200">
                <table class="w-full min-w-[680px] text-left text-base">
                    <caption class="sr-only">Daftar produk dan stok</caption>
                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Produk</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Harga</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Stok</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status stok</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="p in produk" :key="p.id">
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ p.nama_produk }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ rupiah(p.harga) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ p.stok }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-base font-semibold" :class="statusStok(p.stok).kelas">
                                    <component :is="statusStok(p.stok).ikon" class="size-4" aria-hidden="true" />
                                    {{ statusStok(p.stok).label }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <button type="button" :class="kelasTombolTepi" class="!h-11 !px-3" :aria-label="`Ubah produk ${p.nama_produk}`" @click="mulaiUbah(p)">
                                        <Pencil class="size-4" aria-hidden="true" /> Ubah
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex h-11 items-center gap-2 rounded-lg border border-red-300 bg-white px-3 text-base font-semibold text-red-800 hover:bg-red-50"
                                        :aria-label="`Hapus produk ${p.nama_produk}`"
                                        @click="hapus(p)"
                                    >
                                        <Trash2 class="size-4" aria-hidden="true" /> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="produk.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-base text-slate-700">Belum ada produk. Isi formulir di atas untuk menambahkannya.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
