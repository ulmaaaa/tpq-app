<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, CircleAlert, CircleCheck, Users } from 'lucide-vue-next';
import { tanggalPanjang, tanggalPendek } from '../../format';

defineProps({
    judul: String,
    guru: String,
    kelas: Object,
    hariIni: String,
    absensi: Object,
    jumlahPerluPerhatian: Number,
    murid: Array,
    agenda: Array,
});
</script>

<template>
    <Head title="Kelas saya" />

    <div v-if="!kelas" class="rounded-2xl bg-white p-6 ring-1 ring-slate-200">
        <h2 class="text-xl font-bold text-slate-900">Belum ada kelas</h2>
        <p class="mt-2 text-base text-slate-600">
            Anda belum ditugaskan ke kelas mana pun. Hubungi Admin agar akun Anda dihubungkan ke sebuah kelas.
        </p>
    </div>

    <div v-else class="space-y-5">
        <section>
            <p class="text-base text-slate-600">Assalamu'alaikum,</p>
            <h2 class="text-xl font-bold text-slate-900">{{ guru }}</h2>
            <p class="text-base text-slate-700">{{ kelas.nama_kelas }} · {{ tanggalPanjang(hariIni) }}</p>
        </section>

        <!-- Kartu absensi hari ini -->
        <section
            class="rounded-2xl p-5 ring-1"
            :class="absensi.status === 'sudah' ? 'bg-green-50 ring-green-200' : 'bg-amber-50 ring-amber-200'"
            aria-labelledby="judul-absensi"
        >
            <div class="flex items-start gap-3">
                <CircleCheck v-if="absensi.status === 'sudah'" class="mt-0.5 size-6 shrink-0 text-green-800" aria-hidden="true" />
                <CircleAlert v-else class="mt-0.5 size-6 shrink-0 text-amber-800" aria-hidden="true" />
                <div>
                    <h3 id="judul-absensi" class="text-lg font-bold text-slate-900">Absensi hari ini</h3>
                    <p v-if="absensi.status === 'belum'" class="text-base text-slate-800">Belum diisi.</p>
                    <p v-else-if="absensi.status === 'sebagian'" class="text-base text-slate-800">
                        Belum lengkap: baru {{ absensi.terisi }} dari {{ absensi.total }} murid.
                    </p>
                    <p v-else class="text-base text-slate-800">
                        Sudah diisi: hadir {{ absensi.hitung.hadir }}, izin {{ absensi.hitung.izin }},
                        sakit {{ absensi.hitung.sakit }}, alpa {{ absensi.hitung.alpa }}.
                    </p>
                </div>
            </div>
            <Link
                href="/guru/absensi"
                class="mt-4 flex h-12 w-full items-center justify-center rounded-lg text-base font-semibold"
                :class="absensi.status === 'sudah'
                    ? 'border border-green-800 text-green-900 hover:bg-green-100'
                    : 'bg-aksen-gelap text-white hover:bg-aksen'"
            >
                {{ absensi.status === 'sudah' ? 'Lihat atau ubah absensi' : absensi.status === 'sebagian' ? 'Lengkapi absensi' : 'Isi absensi sekarang' }}
            </Link>
        </section>

        <!-- Ringkasan -->
        <section class="grid grid-cols-3 gap-3" aria-label="Ringkasan kelas">
            <div class="rounded-2xl bg-white p-3 text-center ring-1 ring-slate-200">
                <p class="text-2xl font-bold text-slate-900">{{ absensi.total }}</p>
                <p class="text-base text-slate-700">Murid</p>
            </div>
            <div class="rounded-2xl bg-white p-3 text-center ring-1 ring-slate-200">
                <p class="text-2xl font-bold text-slate-900">
                    {{ absensi.terisi > 0 ? `${absensi.hitung.hadir}/${absensi.total}` : '–' }}
                </p>
                <p class="text-base text-slate-700">Hadir</p>
            </div>
            <div class="rounded-2xl bg-white p-3 text-center ring-1 ring-slate-200">
                <p class="text-2xl font-bold text-slate-900">{{ jumlahPerluPerhatian }}</p>
                <p class="text-base text-slate-700">Perlu perhatian</p>
            </div>
        </section>

        <!-- Agenda -->
        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200" aria-labelledby="judul-agenda">
            <h3 id="judul-agenda" class="flex items-center gap-2 text-lg font-bold text-slate-900">
                <CalendarDays class="size-5" aria-hidden="true" /> Agenda terdekat
            </h3>
            <p v-if="agenda.length === 0" class="mt-2 text-base text-slate-600">Belum ada agenda.</p>
            <ul v-else class="mt-3 space-y-3">
                <li v-for="k in agenda" :key="k.id" class="flex gap-3">
                    <span class="w-16 shrink-0 text-base font-semibold text-aksen-gelap">{{ tanggalPendek(k.tanggal_mulai) }}</span>
                    <span class="text-base text-slate-900">
                        {{ k.judul }}
                        <span v-if="k.lokasi" class="block text-slate-600">{{ k.lokasi }}</span>
                    </span>
                </li>
            </ul>
        </section>

        <!-- Daftar murid -->
        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200" aria-labelledby="judul-murid">
            <h3 id="judul-murid" class="flex items-center gap-2 text-lg font-bold text-slate-900">
                <Users class="size-5" aria-hidden="true" /> Murid di kelas ini ({{ murid.length }})
            </h3>
            <ul class="mt-3 divide-y divide-slate-200">
                <li v-for="m in murid" :key="m.id" class="py-3">
                    <p class="text-base font-semibold text-slate-900">{{ m.nama }}</p>
                    <p class="text-base text-slate-600">NIS {{ m.nis }} · {{ m.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</p>
                    <p v-if="m.perhatian.length" class="mt-1 flex items-start gap-1.5 text-base font-medium text-amber-900">
                        <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                        Perlu perhatian: {{ m.perhatian.join('; ') }}
                    </p>
                </li>
            </ul>
        </section>
    </div>
</template>
