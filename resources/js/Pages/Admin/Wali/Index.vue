<script setup>
import { konfirmasi } from '../../../konfirmasi';
import { onBeforeUnmount, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Plus, Search, Trash2 } from 'lucide-vue-next';
import Pagination from '../../../Components/Pagination.vue';
import { kelasInput, kelasTombolTepi, kelasTombolUtama, labelHubungan } from '../../../ui';

const props = defineProps({
    judul: String,
    wali: Object,
    filter: Object,
});

const q = ref(props.filter.q ?? '');
let pewaktu = null;

const kirim = () => {
    router.get('/admin/wali-murid', { q: q.value || undefined }, { preserveState: true, replace: true, preserveScroll: true });
};

const cari = () => {
    clearTimeout(pewaktu);
    pewaktu = setTimeout(kirim, 300);
};

const reset = () => {
    q.value = '';
    kirim();
};

const hapus = async (w) => {
    if (await konfirmasi(`Hapus wali ${w.nama}? Tindakan ini tidak bisa dibatalkan.`)) {
        router.delete(`/admin/wali-murid/${w.id}`, { preserveScroll: true });
    }
};

onBeforeUnmount(() => clearTimeout(pewaktu));
</script>

<template>
    <Head title="Data wali murid" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-64 flex-1">
                <label for="cari" class="mb-1 block text-base font-medium text-slate-800">Cari wali</label>
                <div class="relative">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                    <input
                        id="cari"
                        v-model="q"
                        type="search"
                        placeholder="Nama wali, nomor WhatsApp, atau nama anak"
                        :class="[kelasInput, 'pl-10']"
                        @input="cari"
                    />
                </div>
            </div>
            <Link href="/admin/wali-murid/tambah" :class="kelasTombolUtama">
                <Plus class="size-5" aria-hidden="true" />
                Tambah wali
            </Link>
        </div>

        <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200">
            <table class="w-full min-w-[760px] text-left text-base">
                <caption class="sr-only">Daftar wali murid</caption>
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Nama</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Hubungan</th>
                        <th scope="col" class="px-4 py-3 font-semibold">WhatsApp</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Anak di TPQ</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <tr v-for="w in wali.data" :key="w.id">
                        <td class="px-4 py-3 font-semibold">
                            <Link :href="`/admin/wali-murid/${w.id}`" class="text-slate-900 hover:text-aksen-gelap hover:underline">{{ w.nama }}</Link>
                            <span v-if="w.pekerjaan" class="block font-normal text-slate-600">{{ w.pekerjaan }}</span>
                        </td>
                        <td class="px-4 py-3">{{ labelHubungan[w.hubungan] }}</td>
                        <td class="px-4 py-3">{{ w.no_wa }}</td>
                        <td class="px-4 py-3">
                            <span v-if="w.jumlah_anak === 0" class="text-slate-600">Belum ada</span>
                            <span v-else>{{ w.anak.join(', ') }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <Link :href="`/admin/wali-murid/${w.id}`" :class="kelasTombolTepi" class="!h-11 !px-3" :aria-label="`Lihat detail ${w.nama}`">
                                    <Eye class="size-4" aria-hidden="true" /> Detail
                                </Link>
                                <button
                                    type="button"
                                    class="inline-flex h-11 items-center gap-2 rounded-lg border border-red-300 bg-white px-3 text-base font-semibold text-red-800 hover:bg-red-50"
                                    :aria-label="`Hapus ${w.nama}`"
                                    @click="hapus(w)"
                                >
                                    <Trash2 class="size-4" aria-hidden="true" /> Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="wali.data.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center text-base text-slate-700">
                            Tidak ada wali yang cocok. Coba kata kunci lain, atau
                            <button type="button" class="font-semibold text-aksen-gelap underline" @click="reset">hapus pencarian</button>.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :data="wali" />
    </div>
</template>
