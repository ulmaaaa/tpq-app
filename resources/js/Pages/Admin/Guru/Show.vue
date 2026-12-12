<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CircleCheck, CircleMinus, Pencil } from 'lucide-vue-next';
import StatusMurid from '../../../Components/StatusMurid.vue';
import TombolKembali from '../../../Components/TombolKembali.vue';
import { kelasTombolUtama, tautanDari } from '../../../ui';

defineProps({
    judul: String,
    guru: Object,
});

const page = usePage();
</script>

<template>
    <Head :title="`Detail ${guru.nama}`" />

    <div class="mx-auto max-w-3xl space-y-5">
        <section class="flex flex-wrap items-start justify-between gap-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">{{ guru.nama }}</h2>
                <div class="mt-2"><StatusMurid :status="guru.status" /></div>
            </div>
            <div class="flex flex-wrap gap-3">
                <TombolKembali fallback="/admin/guru" />
                <Link :href="`/admin/guru/${guru.id}/ubah`" :class="kelasTombolUtama">
                    <Pencil class="size-5" aria-hidden="true" /> Ubah data
                </Link>
            </div>
        </section>

        <div class="grid gap-5 md:grid-cols-2">
            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h3 class="mb-3 text-lg font-bold text-slate-900">Data guru</h3>
                <dl class="space-y-3 text-base">
                    <div>
                        <dt class="font-medium text-slate-600">Nomor HP</dt>
                        <dd class="text-slate-900">{{ guru.no_hp ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-600">Alamat</dt>
                        <dd class="text-slate-900">{{ guru.alamat ?? '–' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h3 class="mb-3 text-lg font-bold text-slate-900">Akun login</h3>
                <dl v-if="guru.akun" class="space-y-3 text-base">
                    <div>
                        <dt class="font-medium text-slate-600">Email</dt>
                        <dd class="text-slate-900">{{ guru.akun.email }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-600">Status akun</dt>
                        <dd v-if="guru.akun.is_active" class="inline-flex items-center gap-1.5 font-semibold text-green-800">
                            <CircleCheck class="size-5" aria-hidden="true" /> Bisa masuk
                        </dd>
                        <dd v-else class="inline-flex items-center gap-1.5 font-semibold text-slate-800">
                            <CircleMinus class="size-5" aria-hidden="true" /> Tidak bisa masuk (nonaktif)
                        </dd>
                    </div>
                </dl>
                <p v-else class="text-base text-slate-700">
                    Guru ini belum punya akun login. Buat lewat tombol <strong>Ubah data</strong>.
                </p>
            </section>

            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200 md:col-span-2">
                <h3 class="mb-3 text-lg font-bold text-slate-900">Kelas yang diampu</h3>
                <p v-if="guru.kelas.length === 0" class="text-base text-slate-700">
                    Belum mengampu kelas. Atur lewat tab Kelas, pada kolom guru pengampu.
                </p>
                <ul v-else class="divide-y divide-slate-200">
                    <li v-for="k in guru.kelas" :key="k.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <Link :href="tautanDari(`/admin/guru/kelas/${k.id}`, page.url)" class="text-base font-semibold text-slate-900 hover:text-aksen-gelap hover:underline">{{ k.nama_kelas }}</Link>
                            <p class="text-base text-slate-600">Tahun ajaran {{ k.tahun_ajaran }} · {{ k.murid_aktif }} murid aktif</p>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
