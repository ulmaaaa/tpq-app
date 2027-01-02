<script setup>
import { konfirmasi } from '../../../konfirmasi';
import { onBeforeUnmount, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Plus, Search, Trash2 } from 'lucide-vue-next';
import Pagination from '../../../Components/Pagination.vue';
import StatusMurid from '../../../Components/StatusMurid.vue';
import TabGuruKelas from '../../../Components/TabGuruKelas.vue';
import { kelasInput, kelasTombolTepi, kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    guru: Object,
    filter: Object,
});

const q = ref(props.filter.q ?? '');
let pewaktu = null;

const kirim = () => {
    router.get('/admin/guru', { q: q.value || undefined }, { preserveState: true, replace: true, preserveScroll: true });
};

const cari = () => {
    clearTimeout(pewaktu);
    pewaktu = setTimeout(kirim, 300);
};

const reset = () => {
    q.value = '';
    kirim();
};

const hapus = async (g) => {
    if (await konfirmasi(`Hapus guru ${g.nama}? Akun loginnya (jika ada) ikut dihapus. Tindakan ini tidak bisa dibatalkan.`)) {
        router.delete(`/admin/guru/${g.id}`, { preserveScroll: true });
    }
};

onBeforeUnmount(() => clearTimeout(pewaktu));
</script>

<template>
    <Head title="Data guru" />

    <div>
        <TabGuruKelas aktif="guru" />

        <div class="space-y-4">
            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-64 flex-1">
                    <label for="cari" class="mb-1 block text-base font-medium text-slate-800">Cari guru</label>
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                        <input
                            id="cari"
                            v-model="q"
                            type="search"
                            placeholder="Nama guru, nomor HP, atau email akun"
                            :class="[kelasInput, 'pl-10']"
                            @input="cari"
                        />
                    </div>
                </div>
                <Link href="/admin/guru/tambah" :class="kelasTombolUtama">
                    <Plus class="size-5" aria-hidden="true" />
                    Tambah guru
                </Link>
            </div>

            <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200">
                <table class="w-full min-w-[820px] text-left text-base">
                    <caption class="sr-only">Daftar guru</caption>
                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Nama</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Nomor HP</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Kelas diampu</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Akun login</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="g in guru.data" :key="g.id">
                            <td class="px-4 py-3 font-semibold">
                                <Link :href="`/admin/guru/${g.id}`" class="text-slate-900 hover:text-aksen-gelap hover:underline">{{ g.nama }}</Link>
                            </td>
                            <td class="px-4 py-3">{{ g.no_hp ?? '–' }}</td>
                            <td class="px-4 py-3">{{ g.kelas.length ? g.kelas.join(', ') : 'Belum ada' }}</td>
                            <td class="px-4 py-3">{{ g.email ?? 'Belum punya akun' }}</td>
                            <td class="px-4 py-3"><StatusMurid :status="g.status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <Link :href="`/admin/guru/${g.id}`" :class="kelasTombolTepi" class="!h-11 !px-3" :aria-label="`Lihat detail ${g.nama}`">
                                        <Eye class="size-4" aria-hidden="true" /> Detail
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex h-11 items-center gap-2 rounded-lg border border-red-300 bg-white px-3 text-base font-semibold text-red-800 hover:bg-red-50"
                                        :aria-label="`Hapus ${g.nama}`"
                                        @click="hapus(g)"
                                    >
                                        <Trash2 class="size-4" aria-hidden="true" /> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="guru.data.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-base text-slate-700">
                                Tidak ada guru yang cocok. Coba kata kunci lain, atau
                                <button type="button" class="font-semibold text-aksen-gelap underline" @click="reset">hapus pencarian</button>.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :data="guru" />
        </div>
    </div>
</template>
