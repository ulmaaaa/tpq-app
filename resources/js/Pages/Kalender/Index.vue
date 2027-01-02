<script setup>
import { konfirmasi } from '../../konfirmasi';
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CalendarDays, ChevronLeft, ChevronRight, MapPin, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { tanggalLengkap, tanggalPanjang } from '../../format';
import { geserBulan, hariHijriah, jamAgenda, JENIS, LIBUR, rentangHijriah, tanggalHijriah, kegiatanPadaHari, namaBulan, NAMA_HARI, susunBulan } from '../../kalender';
import { kelasTombolTepi, kelasTombolUtama, tautanDari } from '../../ui';

const props = defineProps({
    judul: String,
    dasarUrl: { type: String, required: true },
    bisaKelola: Boolean,
    bulan: { type: String, required: true },
    hariIni: String,
    kegiatan: Array,
});

const page = usePage();

const pekan = computed(() => susunBulan(props.bulan));
const hrefBulan = (selisih) => `${props.dasarUrl}?bulan=${geserBulan(props.bulan, selisih)}`;

// Hari yang diklik pada kisi: daftar di bawah hanya menampilkan hari itu.
const dipilih = ref(null);

const kegiatanHari = (tanggal) => kegiatanPadaHari(props.kegiatan, tanggal);
const pilihHari = (tanggal) => {
    dipilih.value = dipilih.value === tanggal ? null : tanggal;
};

const tampil = computed(() => (dipilih.value ? kegiatanHari(dipilih.value) : props.kegiatan));

const liburBulan = computed(() => Object.entries(LIBUR).filter(([t]) => t.startsWith(props.bulan)));
const merah = (t) => !!LIBUR[t] || new Date(`${t}T00:00:00`).getDay() === 0;

const labelSel = (sel) => {
    const n = kegiatanHari(sel.tanggal).length;

    return `${tanggalPanjang(sel.tanggal)}, ${tanggalHijriah(sel.tanggal)}${LIBUR[sel.tanggal] ? `, ${LIBUR[sel.tanggal]}` : ''}${sel.tanggal === props.hariIni ? ', hari ini' : ''}, ${n > 0 ? `${n} kegiatan` : 'tidak ada kegiatan'}`;
};

const rentang = (k) =>
    k.tanggal_selesai && k.tanggal_selesai !== k.tanggal_mulai
        ? `${tanggalLengkap(k.tanggal_mulai)} – ${tanggalLengkap(k.tanggal_selesai)}`
        : tanggalLengkap(k.tanggal_mulai);

const hapus = async (k) => {
    if (await konfirmasi(`Hapus kegiatan ${k.judul}? Tindakan ini tidak bisa dibatalkan.`)) {
        router.delete(`/admin/kalender/kegiatan/${k.id}`, { preserveScroll: true });
    }
};

const hrefTambah = computed(() => {
    const dasar = `/admin/kalender/kegiatan/tambah${dipilih.value ? `?tanggal=${dipilih.value}` : ''}`;

    return tautanDari(dasar, page.url);
});
</script>

<template>
    <Head title="Kalender" />

    <div class="mx-auto max-w-4xl space-y-4">
        <!-- Navigasi bulan -->
        <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-3 ring-1 ring-slate-200">
            <Link :href="hrefBulan(-1)" :class="kelasTombolTepi" class="!px-3" aria-label="Bulan sebelumnya">
                <ChevronLeft class="size-5" aria-hidden="true" />
                <span class="hidden sm:inline">Sebelumnya</span>
            </Link>
            <h2 class="text-center text-xl font-bold text-slate-900" aria-live="polite">
                    {{ namaBulan(bulan) }}
                    <span class="block text-sm font-normal text-slate-600">{{ rentangHijriah(bulan) }}</span>
                </h2>
            <Link :href="hrefBulan(1)" :class="kelasTombolTepi" class="!px-3" aria-label="Bulan berikutnya">
                <span class="hidden sm:inline">Berikutnya</span>
                <ChevronRight class="size-5" aria-hidden="true" />
            </Link>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link :href="dasarUrl" :class="kelasTombolTepi">
                <CalendarDays class="size-5" aria-hidden="true" /> Hari ini
            </Link>
            <Link v-if="bisaKelola" :href="hrefTambah" :class="kelasTombolUtama">
                <Plus class="size-5" aria-hidden="true" />
                {{ dipilih ? 'Tambah kegiatan pada tanggal ini' : 'Tambah kegiatan' }}
            </Link>
        </div>

        <!-- Kisi bulan -->
        <section class="rounded-2xl bg-white p-2 ring-1 ring-slate-200 sm:p-3" aria-label="Kisi kalender">
            <div class="grid grid-cols-7 gap-1 text-center" role="row">
                <div v-for="h in NAMA_HARI" :key="h" class="py-1 text-base font-semibold text-slate-600" role="columnheader">{{ h }}</div>
            </div>
            <div v-for="(minggu, i) in pekan" :key="i" class="mt-1 grid grid-cols-7 gap-1" role="row">
                <template v-for="(sel, j) in minggu" :key="j">
                    <div v-if="!sel" class="min-h-12" aria-hidden="true" />
                    <button
                        v-else
                        type="button"
                        class="relative flex min-h-14 flex-col items-center justify-center rounded-lg text-base"
                        :class="[
                            dipilih === sel.tanggal ? 'bg-aksen-gelap font-bold text-white' : merah(sel.tanggal) ? 'font-semibold text-red-700 hover:bg-red-50' : 'text-slate-900 hover:bg-slate-100',
                            sel.tanggal === hariIni && dipilih !== sel.tanggal ? 'font-bold ring-2 ring-aksen' : '',
                        ]"
                        :aria-label="labelSel(sel)"
                        :aria-pressed="dipilih === sel.tanggal"
                        @click="pilihHari(sel.tanggal)"
                    >
                        {{ sel.hari }}
                        <span class="text-xs leading-none opacity-70" aria-hidden="true">{{ hariHijriah(sel.tanggal) }}</span>
                        <span class="mt-0.5 flex h-1.5 gap-0.5" aria-hidden="true">
                            <span
                                v-for="jenis in [...new Set(kegiatanHari(sel.tanggal).map((k) => k.jenis))]"
                                :key="jenis"
                                class="size-1.5 rounded-full"
                                :class="dipilih === sel.tanggal ? 'bg-white' : JENIS[jenis]?.titik"
                            />
                        </span>
                    </button>
                </template>
            </div>
            <ul class="mt-2 flex flex-wrap gap-4 px-1 text-base text-slate-700">
                <li v-for="j in JENIS" :key="j.label" class="flex items-center gap-2"><span class="size-2 rounded-full" :class="j.titik" aria-hidden="true" />{{ j.label }}</li>
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 text-base">
            <p v-if="dipilih" class="font-semibold">{{ tanggalHijriah(dipilih) }}</p>
            <p v-else class="text-slate-600">Angka kecil adalah tanggal Hijriah. Angka merah berarti Minggu atau libur.</p>
            <ul v-if="liburBulan.length" class="mt-2 space-y-1 text-red-800">
                <li v-for="[t, nama] in liburBulan" :key="t">{{ tanggalLengkap(t) }}: {{ nama }}</li>
            </ul>
        </section>

        <!-- Daftar kegiatan -->
        <section class="space-y-3" aria-label="Daftar kegiatan">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-slate-900">
                    {{ dipilih ? `Kegiatan ${tanggalPanjang(dipilih)}` : `Kegiatan bulan ${namaBulan(bulan)}` }}
                </h2>
                <button v-if="dipilih" type="button" class="min-h-11 text-base font-semibold text-aksen-gelap underline" @click="dipilih = null">
                    Tampilkan semua kegiatan bulan ini
                </button>
            </div>

            <p v-if="tampil.length === 0" class="rounded-2xl bg-white p-5 text-base text-slate-700 ring-1 ring-slate-200">
                {{ dipilih ? 'Tidak ada kegiatan pada tanggal ini.' : 'Belum ada kegiatan pada bulan ini.' }}
                <template v-if="bisaKelola"> Tekan Tambah kegiatan untuk membuatnya.</template>
            </p>

            <ul v-else class="space-y-3">
                <li v-for="k in tampil" :key="k.id" class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                    <p class="flex items-center gap-2 text-base font-semibold text-aksen-gelap">
                        <CalendarDays class="size-5 shrink-0" aria-hidden="true" /> {{ rentang(k) }}
                    </p>
                    <h3 class="mt-1 text-lg font-bold text-slate-900">{{ k.judul }}</h3>
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-base text-slate-700">
                        <span class="rounded-lg px-2 py-1 font-semibold" :class="JENIS[k.jenis]?.lencana">{{ JENIS[k.jenis]?.label }}</span>
                        {{ jamAgenda(k) }}
                    </p>
                    <p v-if="k.lokasi" class="mt-1 flex items-center gap-2 text-base text-slate-700">
                        <MapPin class="size-5 shrink-0" aria-hidden="true" /> {{ k.lokasi }}
                    </p>
                    <p v-if="k.deskripsi" class="mt-2 whitespace-pre-line text-base text-slate-800">{{ k.deskripsi }}</p>

                    <div v-if="bisaKelola" class="mt-3 flex flex-wrap gap-2">
                        <Link
                            :href="tautanDari(`/admin/kalender/kegiatan/${k.id}/ubah`, page.url)"
                            :class="kelasTombolTepi"
                            class="!h-11 !px-3"
                            :aria-label="`Ubah kegiatan ${k.judul}`"
                        >
                            <Pencil class="size-4" aria-hidden="true" /> Ubah
                        </Link>
                        <button
                            type="button"
                            class="inline-flex h-11 items-center gap-2 rounded-lg border border-red-300 bg-white px-3 text-base font-semibold text-red-800 hover:bg-red-50"
                            :aria-label="`Hapus kegiatan ${k.judul}`"
                            @click="hapus(k)"
                        >
                            <Trash2 class="size-4" aria-hidden="true" /> Hapus
                        </button>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
