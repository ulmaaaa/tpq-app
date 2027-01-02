<script setup>
import { konfirmasi } from '../../../konfirmasi';
import { onBeforeUnmount, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Plus, Search, Trash2 } from 'lucide-vue-next';
import Pagination from '../../../Components/Pagination.vue';
import StatusMurid from '../../../Components/StatusMurid.vue';
import { kelasInput, kelasTombolTepi, kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    murid: Object,
    filter: Object,
    daftarKelas: Array,
});

const q = ref(props.filter.q ?? '');
const kelas = ref(props.filter.kelas ?? '');
const status = ref(props.filter.status ?? '');

let pewaktu = null;

const kirim = () => {
    router.get(
        '/admin/murid',
        { q: q.value || undefined, kelas: kelas.value || undefined, status: status.value || undefined },
        { preserveState: true, replace: true, preserveScroll: true },
    );
};

// Pencarian menunggu 300 ms setelah mengetik agar tidak memuat ulang di setiap huruf.
const cari = () => {
    clearTimeout(pewaktu);
    pewaktu = setTimeout(kirim, 300);
};

const reset = () => {
    q.value = '';
    kelas.value = '';
    status.value = '';
    kirim();
};

const hapus = async (m) => {
    if (await konfirmasi(`Hapus murid ${m.nama}? Tindakan ini tidak bisa dibatalkan.`)) {
        router.delete(`/admin/murid/${m.id}`, { preserveScroll: true });
    }
};

onBeforeUnmount(() => clearTimeout(pewaktu));
</script>

<template>
    <Head title="Data murid" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-64 flex-1">
                <label for="cari" class="mb-1 block text-base font-medium text-slate-800">Cari murid</label>
                <div class="relative">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                    <input
                        id="cari"
                        v-model="q"
                        type="search"
                        placeholder="Nama murid, NIS, atau nama wali"
                        :class="[kelasInput, 'pl-10']"
                        @input="cari"
                    />
                </div>
            </div>

            <div>
                <label for="filter-kelas" class="mb-1 block text-base font-medium text-slate-800">Kelas</label>
                <select id="filter-kelas" v-model="kelas" :class="kelasInput" @change="kirim">
                    <option value="">Semua kelas</option>
                    <option value="tanpa">Belum punya kelas</option>
                    <option v-for="k in daftarKelas" :key="k.id" :value="String(k.id)">{{ k.nama_kelas }}</option>
                </select>
            </div>

            <div>
                <label for="filter-status" class="mb-1 block text-base font-medium text-slate-800">Status</label>
                <select id="filter-status" v-model="status" :class="kelasInput" @change="kirim">
                    <option value="">Semua status</option>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                    <option value="lulus">Lulus</option>
                </select>
            </div>

            <Link href="/admin/murid/tambah" :class="kelasTombolUtama">
                <Plus class="size-5" aria-hidden="true" />
                Tambah murid
            </Link>
        </div>

        <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200">
            <table class="w-full min-w-[820px] text-left text-base">
                <caption class="sr-only">Daftar murid</caption>
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">NIS</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Nama</th>
                        <th scope="col" class="px-4 py-3 font-semibold">L/P</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Kelas</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Wali</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <tr v-for="m in murid.data" :key="m.id">
                        <td class="px-4 py-3 text-slate-700">{{ m.nis }}</td>
                        <td class="px-4 py-3 font-semibold">
                            <Link :href="`/admin/murid/${m.id}`" class="text-slate-900 hover:text-aksen-gelap hover:underline">{{ m.nama }}</Link>
                        </td>
                        <td class="px-4 py-3">{{ m.jenis_kelamin }}</td>
                        <td class="px-4 py-3">{{ m.kelas ?? 'Belum ada' }}</td>
                        <td class="px-4 py-3">
                            {{ m.wali }}
                            <span class="block text-slate-600">{{ m.no_wa }}</span>
                        </td>
                        <td class="px-4 py-3"><StatusMurid :status="m.status" /></td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <Link :href="`/admin/murid/${m.id}`" :class="kelasTombolTepi" class="!h-11 !px-3" :aria-label="`Lihat detail ${m.nama}`">
                                    <Eye class="size-4" aria-hidden="true" /> Detail
                                </Link>
                                <button
                                    type="button"
                                    class="inline-flex h-11 items-center gap-2 rounded-lg border border-red-300 bg-white px-3 text-base font-semibold text-red-800 hover:bg-red-50"
                                    :aria-label="`Hapus ${m.nama}`"
                                    @click="hapus(m)"
                                >
                                    <Trash2 class="size-4" aria-hidden="true" /> Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="murid.data.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center text-base text-slate-700">
                            Tidak ada murid yang cocok. Coba kata kunci lain, atau
                            <button type="button" class="font-semibold text-aksen-gelap underline" @click="reset">hapus semua pencarian dan filter</button>.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :data="murid" />
    </div>
</template>
