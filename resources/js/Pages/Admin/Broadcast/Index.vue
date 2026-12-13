<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { CircleCheck, Eye, Pencil, Plus } from 'lucide-vue-next';
import Pagination from '../../../Components/Pagination.vue';
import { tanggalLengkap } from '../../../format';
import { kelasTombolTepi, kelasTombolUtama } from '../../../ui';

defineProps({
    judul: String,
    pengumuman: Object,
});
</script>

<template>
    <Head title="Broadcast" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="max-w-2xl text-base text-slate-700">
                Kirim pengumuman ke wali murid lewat WhatsApp. Aplikasi menyiapkan pesannya, lalu Anda menekan kirim di WhatsApp untuk setiap wali.
            </p>
            <Link href="/admin/broadcast/buat" :class="kelasTombolUtama">
                <Plus class="size-5" aria-hidden="true" /> Buat broadcast
            </Link>
        </div>

        <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200">
            <table class="w-full min-w-[760px] text-left text-base">
                <caption class="sr-only">Riwayat broadcast</caption>
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Judul</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Sasaran</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Dibuat</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Wali dikirimi</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <tr v-for="p in pengumuman.data" :key="p.id">
                        <td class="px-4 py-3 font-semibold">
                            <Link :href="`/admin/broadcast/${p.id}`" class="text-slate-900 hover:text-aksen-gelap hover:underline">{{ p.judul }}</Link>
                        </td>
                        <td class="px-4 py-3">{{ p.sasaran }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ tanggalLengkap(p.dibuat) }}</td>
                        <td class="px-4 py-3">
                            <span
                                v-if="p.status === 'terkirim'"
                                class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-base font-semibold text-green-900"
                            >
                                <CircleCheck class="size-4" aria-hidden="true" /> Terkirim
                            </span>
                            <span v-else class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-base font-semibold text-amber-900">
                                <Pencil class="size-4" aria-hidden="true" /> Draf
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ p.terkirim }} dari {{ p.total }}</td>
                        <td class="px-4 py-3">
                            <Link
                                :href="`/admin/broadcast/${p.id}`"
                                :class="kelasTombolTepi"
                                class="!h-11 !px-3"
                                :aria-label="`Buka ${p.judul}`"
                            >
                                <Eye class="size-4" aria-hidden="true" /> Buka
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="pengumuman.data.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-base text-slate-700">
                            Belum ada broadcast. Tekan Buat broadcast untuk menulis pengumuman pertama.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :data="pengumuman" />
    </div>
</template>
