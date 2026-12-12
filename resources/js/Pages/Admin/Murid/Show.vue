<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, CircleX, FileText, Pencil, Thermometer } from 'lucide-vue-next';
import StatusMurid from '../../../Components/StatusMurid.vue';
import TombolKembali from '../../../Components/TombolKembali.vue';
import { tanggalLengkap } from '../../../format';
import { kelasTombolUtama, labelHubungan } from '../../../ui';

defineProps({
    judul: String,
    murid: Object,
    kehadiran: Object,
    nilaiTerbaru: Array,
});

const labelJenis = { harian: 'Harian', ujian: 'Ujian', hafalan: 'Hafalan' };
</script>

<template>
    <Head :title="`Detail ${murid.nama}`" />

    <div class="mx-auto max-w-4xl space-y-5">
        <section class="flex flex-wrap items-start justify-between gap-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">{{ murid.nama }}</h2>
                <p class="mt-1 text-base text-slate-700">NIS {{ murid.nis }} · {{ murid.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</p>
                <div class="mt-2"><StatusMurid :status="murid.status" /></div>
            </div>
            <div class="flex flex-wrap gap-3">
                <TombolKembali fallback="/admin/murid" />
                <Link :href="`/admin/murid/${murid.id}/ubah`" :class="kelasTombolUtama">
                    <Pencil class="size-5" aria-hidden="true" /> Ubah data
                </Link>
            </div>
        </section>

        <div class="grid gap-5 md:grid-cols-2">
            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h3 class="mb-3 text-lg font-bold text-slate-900">Data pribadi</h3>
                <dl class="space-y-3 text-base">
                    <div>
                        <dt class="font-medium text-slate-600">Tempat, tanggal lahir</dt>
                        <dd class="text-slate-900">
                            {{ murid.tempat_lahir ?? '–' }}<span v-if="murid.tanggal_lahir">, {{ tanggalLengkap(murid.tanggal_lahir) }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-600">Alamat</dt>
                        <dd class="text-slate-900">{{ murid.alamat ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-600">Tanggal masuk</dt>
                        <dd class="text-slate-900">{{ tanggalLengkap(murid.tanggal_masuk) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h3 class="mb-3 text-lg font-bold text-slate-900">Kelas</h3>
                <dl v-if="murid.kelas" class="space-y-3 text-base">
                    <div>
                        <dt class="font-medium text-slate-600">Kelas</dt>
                        <dd class="text-slate-900">{{ murid.kelas.nama_kelas }} ({{ murid.kelas.tahun_ajaran }})</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-600">Guru pengampu</dt>
                        <dd class="text-slate-900">{{ murid.kelas.guru ?? 'Belum ada' }}</dd>
                    </div>
                </dl>
                <p v-else class="text-base text-slate-700">Murid ini belum punya kelas. Pilih kelas lewat tombol Ubah data.</p>
            </section>

            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200 md:col-span-2">
                <h3 class="mb-3 text-lg font-bold text-slate-900">Wali murid</h3>
                <dl class="grid gap-3 text-base sm:grid-cols-3">
                    <div>
                        <dt class="font-medium text-slate-600">Nama</dt>
                        <dd class="text-slate-900">{{ murid.wali.nama }} ({{ labelHubungan[murid.wali.hubungan] }})</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-600">WhatsApp</dt>
                        <dd class="text-slate-900">{{ murid.wali.no_wa }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-600">Pekerjaan</dt>
                        <dd class="text-slate-900">{{ murid.wali.pekerjaan ?? '–' }}</dd>
                    </div>
                    <div class="sm:col-span-3">
                        <dt class="font-medium text-slate-600">Alamat</dt>
                        <dd class="text-slate-900">{{ murid.wali.alamat ?? '–' }}</dd>
                    </div>
                    <div v-if="murid.wali.anak_lain.length" class="sm:col-span-3">
                        <dt class="font-medium text-slate-600">Saudara di TPQ</dt>
                        <dd class="text-slate-900">{{ murid.wali.anak_lain.join(', ') }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h3 class="mb-3 text-lg font-bold text-slate-900">Kehadiran {{ kehadiran.hari }} hari terakhir</h3>
                <p v-if="kehadiran.total === 0" class="text-base text-slate-700">Belum ada data absensi pada rentang ini.</p>
                <ul v-else class="grid grid-cols-2 gap-3 text-base">
                    <li class="flex items-center gap-2 rounded-lg bg-green-50 p-3 font-semibold text-green-900">
                        <CircleCheck class="size-5" aria-hidden="true" /> Hadir {{ kehadiran.hitung.hadir }}
                    </li>
                    <li class="flex items-center gap-2 rounded-lg bg-blue-50 p-3 font-semibold text-blue-900">
                        <FileText class="size-5" aria-hidden="true" /> Izin {{ kehadiran.hitung.izin }}
                    </li>
                    <li class="flex items-center gap-2 rounded-lg bg-amber-50 p-3 font-semibold text-amber-900">
                        <Thermometer class="size-5" aria-hidden="true" /> Sakit {{ kehadiran.hitung.sakit }}
                    </li>
                    <li class="flex items-center gap-2 rounded-lg bg-red-50 p-3 font-semibold text-red-900">
                        <CircleX class="size-5" aria-hidden="true" /> Alpa {{ kehadiran.hitung.alpa }}
                    </li>
                </ul>
            </section>

            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h3 class="mb-3 text-lg font-bold text-slate-900">Nilai terbaru</h3>
                <p v-if="nilaiTerbaru.length === 0" class="text-base text-slate-700">Belum ada nilai yang dicatat.</p>
                <ul v-else class="divide-y divide-slate-200">
                    <li v-for="n in nilaiTerbaru" :key="n.id" class="py-2 text-base">
                        <p class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900">{{ n.materi }} · {{ labelJenis[n.jenis] }}</span>
                            <span class="font-bold text-slate-900">{{ n.nilai }}</span>
                        </p>
                        <p class="flex flex-wrap items-center justify-between gap-2 text-slate-600">
                            <span>{{ tanggalLengkap(n.tanggal) }}</span>
                            <span v-if="n.lulus" class="inline-flex items-center gap-1 font-semibold text-green-800"><CircleCheck class="size-4" aria-hidden="true" /> Lulus</span>
                            <span v-else class="inline-flex items-center gap-1 font-semibold text-amber-900"><CircleAlert class="size-4" aria-hidden="true" /> Perlu ulang</span>
                        </p>
                        <p v-if="n.catatan" class="text-slate-700">{{ n.catatan }}</p>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
