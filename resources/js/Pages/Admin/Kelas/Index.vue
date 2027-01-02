<script setup>
import { konfirmasi } from '../../../konfirmasi';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Plus, Trash2 } from 'lucide-vue-next';
import TabGuruKelas from '../../../Components/TabGuruKelas.vue';
import { kelasTombolTepi, kelasTombolUtama } from '../../../ui';

defineProps({
    judul: String,
    kelas: Array,
});

const hapus = async (k) => {
    if (await konfirmasi(`Hapus kelas ${k.nama_kelas}? Tindakan ini tidak bisa dibatalkan.`)) {
        router.delete(`/admin/guru/kelas/${k.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Data kelas" />

    <div>
        <TabGuruKelas aktif="kelas" />

        <div class="space-y-4">
            <div class="flex justify-end">
                <Link href="/admin/guru/kelas/tambah" :class="kelasTombolUtama">
                    <Plus class="size-5" aria-hidden="true" />
                    Tambah kelas
                </Link>
            </div>

            <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200">
                <table class="w-full min-w-[720px] text-left text-base">
                    <caption class="sr-only">Daftar kelas</caption>
                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Nama kelas</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Tahun ajaran</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Guru pengampu</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Murid aktif</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="k in kelas" :key="k.id">
                            <td class="px-4 py-3 font-semibold">
                                <Link :href="`/admin/guru/kelas/${k.id}`" class="text-slate-900 hover:text-aksen-gelap hover:underline">{{ k.nama_kelas }}</Link>
                            </td>
                            <td class="px-4 py-3">{{ k.tahun_ajaran }}</td>
                            <td class="px-4 py-3">{{ k.guru ?? 'Belum ada' }}</td>
                            <td class="px-4 py-3">{{ k.murid_aktif }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <Link :href="`/admin/guru/kelas/${k.id}`" :class="kelasTombolTepi" class="!h-11 !px-3" :aria-label="`Lihat detail ${k.nama_kelas}`">
                                        <Eye class="size-4" aria-hidden="true" /> Detail
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex h-11 items-center gap-2 rounded-lg border border-red-300 bg-white px-3 text-base font-semibold text-red-800 hover:bg-red-50"
                                        :aria-label="`Hapus ${k.nama_kelas}`"
                                        @click="hapus(k)"
                                    >
                                        <Trash2 class="size-4" aria-hidden="true" /> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="kelas.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-base text-slate-700">Belum ada kelas. Tekan Tambah kelas untuk membuatnya.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
