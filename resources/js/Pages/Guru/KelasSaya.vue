<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { BookOpen, CalendarDays, ChartColumn, Check, ChevronRight, Clock, TriangleAlert, Users } from 'lucide-vue-next';
import { jamAgenda, JENIS } from '../../kalender';
import { tanggalPanjang, tanggalPendek } from '../../format';

const props = defineProps({
    grafik: Array,
    nilaiTerbaru: Object,
    judul: String,
    guru: String,
    kelas: Object,
    hariIni: String,
    absensi: Object,
    jumlahPerluPerhatian: Number,
    kehadiranPekan: Number,
    murid: Array,
    agenda: Array,
});

const cari = ref('');
const semua = ref(false);
const semuaPerhatian = ref(false);
const perhatian = computed(() => (props.murid ?? []).filter((m) => m.perhatian.length));
const cocok = computed(() => (props.murid ?? []).filter((m) => m.nama.toLowerCase().includes(cari.value.trim().toLowerCase())));
const tampil = computed(() => (semua.value || cari.value ? cocok.value : cocok.value.slice(0, 5)));
const hari = (t) => new Intl.DateTimeFormat('id-ID', { weekday: 'short' }).format(new Date(`${t}T00:00:00`));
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
            <h1 class="text-2xl leading-snug font-bold text-slate-900">Assalamu'alaikum,<br />{{ guru }}</h1>
            <p class="text-base text-slate-700">{{ kelas.nama_kelas }} · {{ tanggalPanjang(hariIni) }}</p>
        </section>

        <!-- Kartu absensi hari ini -->
        <section class="space-y-3 rounded-2xl border border-aksen bg-aksen-lembut p-4" aria-labelledby="judul-absensi">
            <h2 id="judul-absensi" class="text-xl font-bold text-aksen-gelap">Absensi hari ini</h2>
            <p
                class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-base font-semibold"
                :class="absensi.status === 'sudah' ? 'bg-green-50 text-green-900' : 'bg-amber-100 text-amber-900'"
            >
                <component :is="absensi.status === 'sudah' ? Check : Clock" class="size-5" aria-hidden="true" />
                {{ absensi.status === 'sudah' ? 'Sudah diisi' : absensi.status === 'sebagian' ? 'Belum lengkap' : 'Belum diisi' }}
            </p>
            <p class="text-base text-slate-900">{{ absensi.terisi }} dari {{ absensi.total }} murid dicatat</p>
            <p v-if="absensi.terisi" class="text-base text-slate-900">
                {{ absensi.hitung.hadir }} Hadir · {{ absensi.hitung.izin }} Izin · {{ absensi.hitung.sakit }} Sakit · {{ absensi.hitung.alpa }} Alpa
            </p>
            <div class="h-1.5 overflow-hidden rounded-full bg-white" aria-hidden="true">
                <div class="h-full bg-green-700" :style="{ width: `${absensi.total ? (absensi.terisi / absensi.total) * 100 : 0}%` }"></div>
            </div>
            <Link
                href="/guru/absensi"
                class="flex h-12 items-center justify-center rounded-xl border border-aksen-gelap bg-white text-base font-semibold text-aksen-gelap active:bg-aksen-gelap active:text-white"
            >
                {{ absensi.status === 'sudah' ? 'Lihat absensi' : absensi.status === 'sebagian' ? 'Lengkapi absensi' : 'Isi absensi sekarang' }}
            </Link>
            <Link href="/guru/nilai" class="flex h-12 items-center justify-center rounded-xl border border-aksen-gelap bg-white text-base font-semibold text-aksen-gelap active:bg-aksen-gelap active:text-white">Input nilai</Link>
        </section>

        <!-- Ringkasan -->
        <section class="grid grid-cols-3 gap-2" aria-label="Ringkasan kelas">
            <div class="rounded-2xl border border-slate-200 bg-white p-3">
                <Users class="size-5 text-aksen-gelap" aria-hidden="true" />
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ absensi.total }}</p>
                <p class="text-base text-slate-600">Murid</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-3">
                <Check class="size-5 text-aksen-gelap" aria-hidden="true" />
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ kehadiranPekan === null ? '–' : `${kehadiranPekan}%` }}</p>
                <p class="text-base text-slate-600">Kehadiran 7 hari terakhir</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-3">
                <TriangleAlert class="size-5 text-aksen-gelap" aria-hidden="true" />
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ jumlahPerluPerhatian }}</p>
                <p class="text-base text-slate-600">Murid perlu perhatian</p>
            </div>
        </section>

        <section aria-labelledby="judul-aksi">
            <h2 id="judul-aksi" class="mb-3 text-lg font-bold text-slate-900">Aksi cepat</h2>
            <div class="grid grid-cols-2 gap-2">
                <Link href="/guru/absensi" class="flex h-14 items-center justify-center gap-2 rounded-xl border border-aksen-gelap bg-white text-base font-semibold text-aksen-gelap active:bg-aksen-gelap active:text-white">
                    <CalendarDays class="size-5" aria-hidden="true" /> Isi absensi
                </Link>
                <Link href="/guru/nilai" class="flex h-14 items-center justify-center gap-2 rounded-xl border border-aksen-gelap bg-white text-base font-semibold text-aksen-gelap active:bg-aksen-gelap active:text-white">
                    <ChartColumn class="size-5" aria-hidden="true" /> Input nilai
                </Link>
                <Link href="/guru/kalender" class="flex h-14 items-center justify-center gap-2 rounded-xl border border-aksen-gelap bg-white text-base font-semibold text-aksen-gelap active:bg-aksen-gelap active:text-white"><CalendarDays class="size-5" aria-hidden="true" /> Lihat kalender</Link>
                <a href="#daftar-murid" class="flex h-14 items-center justify-center gap-2 rounded-xl border border-aksen-gelap bg-white text-base font-semibold text-aksen-gelap active:bg-aksen-gelap active:text-white"><Users class="size-5" aria-hidden="true" /> Daftar murid</a>
            </div>
        </section>

        <section v-if="perhatian.length" class="space-y-2">
            <h2 class="text-lg font-bold text-slate-900">Murid perlu perhatian</h2>
            <Link v-for="m in semuaPerhatian ? perhatian : perhatian.slice(0, 5)" :key="m.id" :href="`/guru/murid/${m.id}`" class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3">
                <span class="flex-1 text-base">
                    <span class="block font-semibold">{{ m.nama }}</span>
                    <span class="text-slate-600">{{ m.perhatian.join('; ') }}</span>
                </span>
                <span class="rounded-lg px-2 py-1 text-base font-semibold" :class="m.perhatian[0].startsWith('Alpa') ? 'bg-red-50 text-red-900' : 'bg-amber-50 text-amber-900'">
                    {{ m.perhatian[0].startsWith('Alpa') ? '⊗ Alpa' : '↻ Nilai' }}
                </span>
                <ChevronRight class="size-5" aria-hidden="true" />
            </Link>
            <button v-if="!semuaPerhatian && perhatian.length > 5" type="button" class="min-h-11 w-full font-semibold text-aksen-gelap underline" @click="semuaPerhatian = true">
                Lihat semua {{ perhatian.length }} murid
            </button>
        </section>

        <section v-if="grafik.length">
            <h2 class="mb-2 text-lg font-bold text-slate-900">Kehadiran 7 hari terakhir</h2>
            <ul class="flex items-end justify-around rounded-2xl border border-slate-200 bg-white p-4">
                <li v-for="g in grafik" :key="g.tanggal" class="flex flex-col items-center gap-1 text-base">
                    <span class="font-semibold">{{ g.persen }}%</span>
                    <span class="w-9 rounded bg-aksen-gelap" :style="{ height: `${g.persen * 0.8}px` }" aria-hidden="true"></span>
                    <span class="text-slate-600">{{ hari(g.tanggal) }}</span>
                </li>
            </ul>
        </section>

        <section v-if="nilaiTerbaru">
            <h2 class="mb-2 text-lg font-bold text-slate-900">Nilai terbaru</h2>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 text-base">
                <p class="flex justify-between text-slate-600">{{ nilaiTerbaru.materi }} <BookOpen class="size-5 text-aksen-gelap" aria-hidden="true" /></p>
                <p class="mt-2 text-2xl font-bold">Rata-rata kelas {{ nilaiTerbaru.rata }}</p>
                <p class="mt-1 text-slate-600">{{ nilaiTerbaru.lulus }} Lulus · {{ nilaiTerbaru.ulang }} Perlu ulang</p>
                <Link href="/guru/nilai" class="mt-2 flex min-h-11 items-center justify-center font-semibold text-aksen-gelap underline">Lihat nilai</Link>
            </div>
        </section>

        <section class="space-y-2">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900">Agenda terdekat</h2>
                <Link href="/guru/kalender" class="flex min-h-11 items-center font-semibold text-aksen-gelap underline">Lihat kalender</Link>
            </div>
            <p v-if="!agenda.length" class="text-base text-slate-600">Belum ada agenda.</p>
            <article v-for="k in agenda" :key="k.id" class="flex gap-3 rounded-2xl border border-slate-200 bg-white p-3 text-base">
                <p class="w-16 shrink-0 self-center rounded-xl bg-aksen-lembut p-2 text-center font-bold text-aksen-gelap">{{ tanggalPendek(k.tanggal_mulai) }}</p>
                <div>
                    <p class="font-semibold">{{ k.judul }}</p>
                    <p class="text-slate-600">{{ [JENIS[k.jenis]?.label, jamAgenda(k), k.lokasi].filter(Boolean).join(' · ') }}</p>
                </div>
            </article>
        </section>

        <section id="daftar-murid" class="scroll-mt-4 space-y-2">
            <h2 class="text-lg font-bold text-slate-900">Daftar murid</h2>
            <input v-model="cari" type="search" placeholder="Cari nama murid" aria-label="Cari nama murid" class="h-12 w-full rounded-xl border border-slate-400 bg-white px-3 text-base" />
            <p v-if="!cocok.length" class="text-base text-slate-600">Tidak ada murid dengan nama itu.</p>
            <Link v-for="m in tampil" :key="m.id" :href="`/guru/murid/${m.id}`" class="flex min-h-14 items-center justify-between rounded-2xl border border-slate-200 bg-white p-3 text-base font-semibold">
                {{ m.nama }} <ChevronRight class="size-5" aria-hidden="true" />
            </Link>
            <button v-if="!cari && !semua && murid.length > 5" type="button" class="min-h-11 w-full font-semibold text-aksen-gelap underline" @click="semua = true">
                Lihat semua {{ murid.length }} murid
            </button>
        </section>
    </div>
</template>
