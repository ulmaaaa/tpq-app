<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Pencil } from 'lucide-vue-next';
import StatusMurid from '../../../Components/StatusMurid.vue';
import { kelasTombolTepi, kelasTombolUtama, labelHubungan } from '../../../ui';

defineProps({
    judul: String,
    wali: Object,
    anak: Array,
});
</script>

<template>
    <Head :title="`Detail ${wali.nama}`" />

    <div class="mx-auto max-w-3xl space-y-5">
        <section class="flex flex-wrap items-start justify-between gap-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">{{ wali.nama }}</h2>
                <p class="mt-1 text-base text-slate-700">{{ labelHubungan[wali.hubungan] }} · WhatsApp {{ wali.no_wa }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <Link href="/admin/wali-murid" :class="kelasTombolTepi">Kembali ke daftar</Link>
                <Link :href="`/admin/wali-murid/${wali.id}/ubah`" :class="kelasTombolUtama">
                    <Pencil class="size-5" aria-hidden="true" /> Ubah data
                </Link>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h3 class="mb-3 text-lg font-bold text-slate-900">Data wali</h3>
            <dl class="grid gap-3 text-base sm:grid-cols-2">
                <div>
                    <dt class="font-medium text-slate-600">Pekerjaan</dt>
                    <dd class="text-slate-900">{{ wali.pekerjaan ?? '–' }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-slate-600">Alamat</dt>
                    <dd class="text-slate-900">{{ wali.alamat ?? '–' }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h3 class="mb-3 text-lg font-bold text-slate-900">Anak di TPQ ({{ anak.length }})</h3>
            <p v-if="anak.length === 0" class="text-base text-slate-700">Belum ada murid yang terhubung dengan wali ini.</p>
            <ul v-else class="divide-y divide-slate-200">
                <li v-for="a in anak" :key="a.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div>
                        <Link :href="`/admin/murid/${a.id}`" class="text-base font-semibold text-slate-900 hover:text-aksen-gelap hover:underline">{{ a.nama }}</Link>
                        <p class="text-base text-slate-600">NIS {{ a.nis }} · {{ a.kelas ?? 'Belum ada kelas' }}</p>
                    </div>
                    <StatusMurid :status="a.status" />
                </li>
            </ul>
        </section>
    </div>
</template>
