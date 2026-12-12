<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Pencil } from 'lucide-vue-next';
import StatusMurid from '../../../Components/StatusMurid.vue';
import TombolKembali from '../../../Components/TombolKembali.vue';
import { kelasTombolUtama, tautanDari } from '../../../ui';

defineProps({
    judul: String,
    kelas: Object,
    murid: Array,
    jumlahAktif: Number,
});

const page = usePage();
</script>

<template>
    <Head :title="`Detail ${kelas.nama_kelas}`" />

    <div class="mx-auto max-w-3xl space-y-5">
        <section class="flex flex-wrap items-start justify-between gap-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">{{ kelas.nama_kelas }}</h2>
                <p class="mt-1 text-base text-slate-700">Tahun ajaran {{ kelas.tahun_ajaran }}</p>
                <p class="text-base text-slate-700">
                    Guru pengampu:
                    <Link v-if="kelas.guru" :href="tautanDari(`/admin/guru/${kelas.guru.id}`, page.url)" class="font-semibold text-aksen-gelap underline">{{ kelas.guru.nama }}</Link>
                    <span v-else class="font-semibold">Belum ada</span>
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <TombolKembali fallback="/admin/guru/kelas" />
                <Link :href="`/admin/guru/kelas/${kelas.id}/ubah`" :class="kelasTombolUtama">
                    <Pencil class="size-5" aria-hidden="true" /> Ubah data
                </Link>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h3 class="mb-3 text-lg font-bold text-slate-900">Murid di kelas ini ({{ jumlahAktif }} aktif)</h3>
            <p v-if="murid.length === 0" class="text-base text-slate-700">Belum ada murid. Tempatkan murid lewat Ubah data murid, pada kolom Kelas.</p>
            <ul v-else class="divide-y divide-slate-200">
                <li v-for="m in murid" :key="m.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div>
                        <Link :href="tautanDari(`/admin/murid/${m.id}`, page.url)" class="text-base font-semibold text-slate-900 hover:text-aksen-gelap hover:underline">{{ m.nama }}</Link>
                        <p class="text-base text-slate-600">NIS {{ m.nis }}</p>
                    </div>
                    <StatusMurid :status="m.status" />
                </li>
            </ul>
        </section>
    </div>
</template>
