<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CalendarDays, GraduationCap, Megaphone, Plus, Users, UserRound, Wallet, TrendingDown, TrendingUp } from 'lucide-vue-next';
import GrafikBatang from '../../Components/GrafikBatang.vue';
import { rupiah, tanggalLengkap, tanggalPanjang } from '../../format';
import { namaBulan, statusAgenda } from '../../kalender';
import { kelasTombolTepi, kelasTombolUtama, tautanDari } from '../../ui';

const props = defineProps({
    judul: String,
    bisaKelola: Boolean,
    dasarUrl: String,
    hariIni: String,
    bulanIni: String,
    ringkasan: Object,
    grafik: Array,
    agenda: Array,
    transaksiTerbaru: Array,
});

const page = usePage();
const nama = computed(() => page.props.auth.user.nama);
const agendaTerdekat = computed(() => props.agenda[0] ?? null);

const rentang = (k) =>
    k.tanggal_selesai && k.tanggal_selesai !== k.tanggal_mulai
        ? `${tanggalLengkap(k.tanggal_mulai)} – ${tanggalLengkap(k.tanggal_selesai)}`
        : tanggalLengkap(k.tanggal_mulai);

const dari = (href) => tautanDari(href, page.url);
</script>

<template>
    <Head title="Dashboard" />

    <div class="mx-auto max-w-6xl space-y-5">
        <section class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-base text-slate-600">Assalamu'alaikum,</p>
                <h2 class="text-xl font-bold text-slate-900">{{ nama }}</h2>
                <p class="text-base text-slate-700">{{ tanggalPanjang(hariIni) }}</p>
            </div>

            <!-- Pintasan (hanya Admin) -->
            <div v-if="bisaKelola" class="flex flex-wrap gap-3" aria-label="Pintasan">
                <Link :href="dari('/admin/murid/tambah')" :class="kelasTombolUtama">
                    <Plus class="size-5" aria-hidden="true" /> Tambah murid
                </Link>
                <Link :href="dari('/admin/keuangan/transaksi/tambah')" :class="kelasTombolTepi">
                    <Wallet class="size-5" aria-hidden="true" /> Catat transaksi
                </Link>
                <Link :href="dari('/admin/broadcast/buat')" :class="kelasTombolTepi">
                    <Megaphone class="size-5" aria-hidden="true" /> Buat broadcast
                </Link>
            </div>
        </section>

        <!-- Empat kartu ringkasan -->
        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan">
            <component :is="bisaKelola ? Link : 'div'" v-bind="bisaKelola ? { href: '/admin/murid' } : {}" class="block rounded-2xl bg-white p-4 ring-1 ring-slate-200" :class="bisaKelola ? 'hover:ring-aksen' : ''">
                <p class="flex items-center gap-2 text-base font-medium text-slate-600"><Users class="size-5" aria-hidden="true" /> Murid aktif</p>
                <p class="mt-1 text-3xl font-bold text-slate-900">{{ ringkasan.murid_aktif }}</p>
                <p class="text-base text-slate-600">di {{ ringkasan.jumlah_kelas }} kelas</p>
            </component>

            <component :is="bisaKelola ? Link : 'div'" v-bind="bisaKelola ? { href: '/admin/guru' } : {}" class="block rounded-2xl bg-white p-4 ring-1 ring-slate-200" :class="bisaKelola ? 'hover:ring-aksen' : ''">
                <p class="flex items-center gap-2 text-base font-medium text-slate-600"><GraduationCap class="size-5" aria-hidden="true" /> Guru</p>
                <p class="mt-1 text-3xl font-bold text-slate-900">{{ ringkasan.guru_aktif }}</p>
                <p class="text-base text-slate-600">guru aktif</p>
            </component>

            <component :is="bisaKelola ? Link : 'div'" v-bind="bisaKelola ? { href: '/admin/keuangan' } : {}" class="block rounded-2xl bg-aksen-lembut p-4 ring-1 ring-slate-200" :class="bisaKelola ? 'hover:ring-aksen' : ''">
                <p class="flex items-center gap-2 text-base font-medium text-slate-700"><Wallet class="size-5" aria-hidden="true" /> Saldo kas</p>
                <p class="mt-1 text-2xl font-bold text-aksen-gelap">{{ rupiah(ringkasan.saldo_kas) }}</p>
                <p class="text-base text-slate-700">
                    {{ namaBulan(bulanIni) }}:
                    <span class="font-semibold text-green-900">+ {{ rupiah(ringkasan.pemasukan_bulan) }}</span>,
                    <span class="font-semibold text-red-900">− {{ rupiah(ringkasan.pengeluaran_bulan) }}</span>
                </p>
            </component>

            <component :is="Link" :href="`${dasarUrl}/kalender`" class="block rounded-2xl bg-white p-4 ring-1 ring-slate-200 hover:ring-aksen">
                <p class="flex items-center gap-2 text-base font-medium text-slate-600"><CalendarDays class="size-5" aria-hidden="true" /> Agenda terdekat</p>
                <template v-if="agendaTerdekat">
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ agendaTerdekat.judul }}</p>
                    <p class="text-base text-slate-700">{{ rentang(agendaTerdekat) }}</p>
                    <p class="text-base font-semibold text-aksen-gelap">{{ statusAgenda(agendaTerdekat, hariIni) }}</p>
                </template>
                <p v-else class="mt-1 text-base text-slate-700">Belum ada agenda.</p>
            </component>
        </section>

        <div class="grid gap-5 lg:grid-cols-5">
            <!-- Grafik -->
            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200 lg:col-span-3" aria-labelledby="judul-grafik">
                <h2 id="judul-grafik" class="mb-3 text-lg font-bold text-slate-900">Pemasukan dan pengeluaran, {{ grafik.length }} bulan terakhir</h2>
                <GrafikBatang :data="grafik" />
            </section>

            <!-- Agenda -->
            <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200 lg:col-span-2" aria-labelledby="judul-agenda">
                <h2 id="judul-agenda" class="mb-3 text-lg font-bold text-slate-900">Kegiatan yang akan datang</h2>
                <p v-if="agenda.length === 0" class="text-base text-slate-700">Belum ada kegiatan yang akan datang.</p>
                <ul v-else class="divide-y divide-slate-200">
                    <li v-for="k in agenda" :key="k.id" class="py-3">
                        <p class="text-base font-semibold text-slate-900">{{ k.judul }}</p>
                        <p class="text-base text-slate-700">{{ rentang(k) }}<span v-if="k.lokasi"> · {{ k.lokasi }}</span></p>
                        <p class="text-base font-semibold text-aksen-gelap">{{ statusAgenda(k, hariIni) }}</p>
                    </li>
                </ul>
                <Link :href="`${dasarUrl}/kalender`" class="mt-3 inline-flex min-h-11 items-center text-base font-semibold text-aksen-gelap underline">Buka kalender</Link>
            </section>
        </div>

        <!-- Transaksi terbaru -->
        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200" aria-labelledby="judul-transaksi">
            <h2 id="judul-transaksi" class="mb-3 text-lg font-bold text-slate-900">Transaksi keuangan terbaru</h2>
            <p v-if="transaksiTerbaru.length === 0" class="text-base text-slate-700">Belum ada transaksi.</p>
            <ul v-else class="divide-y divide-slate-200">
                <li v-for="t in transaksiTerbaru" :key="t.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <p class="text-base font-semibold text-slate-900">{{ t.kategori }}</p>
                        <p class="text-base text-slate-600">{{ tanggalLengkap(t.tanggal) }}<span v-if="t.keterangan"> · {{ t.keterangan }}</span></p>
                    </div>
                    <p class="flex items-center gap-1.5 text-base font-bold whitespace-nowrap" :class="t.jenis === 'pemasukan' ? 'text-green-900' : 'text-red-900'">
                        <component :is="t.jenis === 'pemasukan' ? TrendingUp : TrendingDown" class="size-5" aria-hidden="true" />
                        {{ t.jenis === 'pemasukan' ? '+' : '−' }} {{ rupiah(t.nominal) }}
                    </p>
                </li>
            </ul>
            <Link v-if="bisaKelola" href="/admin/keuangan" class="mt-3 inline-flex min-h-11 items-center text-base font-semibold text-aksen-gelap underline">Lihat semua transaksi</Link>
            <Link v-else href="/kepala/laporan" class="mt-3 inline-flex min-h-11 items-center text-base font-semibold text-aksen-gelap underline">Buka laporan</Link>
        </section>
    </div>
</template>
