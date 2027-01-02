<script setup>
import { konfirmasi } from '../../../konfirmasi';
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, Clock, Info, Pencil, Send, Trash2 } from 'lucide-vue-next';
import PratinjauWa from '../../../Components/PratinjauWa.vue';
import TombolKembali from '../../../Components/TombolKembali.vue';
import { jam, susunPesan, tautanWa } from '../../../broadcast';
import { tanggalLengkap } from '../../../format';
import { kelasTombolTepi, kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    namaTpq: String,
    pengumuman: Object,
    wali: Array,
});

const pesanBlokir = ref('');

const jumlahTotal = computed(() => props.wali.length);
const jumlahKirim = computed(() => props.wali.filter((w) => w.dikirim_pada).length);
const persen = computed(() => (jumlahTotal.value ? Math.round((jumlahKirim.value / jumlahTotal.value) * 100) : 0));
const belumDikirim = computed(() => props.wali.filter((w) => !w.dikirim_pada));
const selesai = computed(() => props.pengumuman.status === 'terkirim');

// Contoh pesan untuk wali pertama sebagai pratinjau.
const contoh = computed(() => {
    const w = props.wali[0];

    return susunPesan({
        judul: props.pengumuman.judul,
        isi: props.pengumuman.isi,
        namaWali: w?.nama ?? '(nama wali)',
        hubungan: w?.hubungan ?? 'wali',
        namaTpq: props.namaTpq,
    });
});

// Buka WhatsApp DULU (harus langsung dari klik agar tidak diblokir browser), baru catat ke server.
const kirim = (w) => {
    pesanBlokir.value = '';

    const pesan = susunPesan({
        judul: props.pengumuman.judul,
        isi: props.pengumuman.isi,
        namaWali: w.nama,
        hubungan: w.hubungan,
        namaTpq: props.namaTpq,
    });

    const jendela = window.open(tautanWa(w.no_wa, pesan), '_blank');

    if (!jendela) {
        pesanBlokir.value = 'Browser memblokir jendela WhatsApp, jadi wali ini belum dicatat terkirim. Izinkan pop-up untuk situs ini (ikon di kolom alamat), lalu tekan tombol lagi.';
        return;
    }

    jendela.opener = null;
    router.post(`/admin/broadcast/${props.pengumuman.id}/wali/${w.id}/kirim`, {}, { preserveScroll: true });
};

const kirimBerikutnya = () => {
    if (belumDikirim.value.length) kirim(belumDikirim.value[0]);
};

const selesaikan = async () => {
    const sisa = belumDikirim.value.length;
    const pesan = sisa > 0
        ? `Masih ada ${sisa} wali yang belum dikirimi. Tetap selesaikan broadcast ini?`
        : 'Semua wali sudah dikirimi. Selesaikan broadcast ini?';

    if (await konfirmasi(pesan, { judul: 'Selesaikan broadcast?', ya: 'Ya, selesaikan' })) {
        router.post(`/admin/broadcast/${props.pengumuman.id}/selesai`, {}, { preserveScroll: true });
    }
};

const hapus = async () => {
    if (await konfirmasi(`Hapus draf "${props.pengumuman.judul}"? Catatan pengiriman ke wali juga ikut terhapus.`)) {
        router.delete(`/admin/broadcast/${props.pengumuman.id}`);
    }
};

const waktuKirim = (w) => `${tanggalLengkap(w.dikirim_pada.slice(0, 10))}, ${jam(w.dikirim_pada)}`;
</script>

<template>
    <Head :title="pengumuman.judul" />

    <div class="mx-auto max-w-5xl space-y-5">
        <section class="flex flex-wrap items-start justify-between gap-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">{{ pengumuman.judul }}</h2>
                <p class="mt-1 text-base text-slate-700">Sasaran: {{ pengumuman.sasaran }}</p>
                <p v-if="selesai" class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-base font-semibold text-green-900">
                    <CircleCheck class="size-4" aria-hidden="true" />
                    Terkirim, diselesaikan {{ tanggalLengkap(pengumuman.dikirim_pada.slice(0, 10)) }}, {{ jam(pengumuman.dikirim_pada) }}
                </p>
                <p v-else class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-base font-semibold text-amber-900">
                    <Pencil class="size-4" aria-hidden="true" /> Draf, belum diselesaikan
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <TombolKembali fallback="/admin/broadcast" />
                <Link v-if="pengumuman.bisa_diubah" :href="`/admin/broadcast/${pengumuman.id}/ubah`" :class="kelasTombolTepi">
                    <Pencil class="size-5" aria-hidden="true" /> Ubah pesan
                </Link>
            </div>
        </section>

        <div class="grid gap-5 lg:grid-cols-[1fr_22rem]">
            <section class="space-y-4" aria-label="Daftar kirim">
                <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                    <p class="text-lg font-bold text-slate-900">{{ jumlahKirim }} dari {{ jumlahTotal }} wali sudah dikirimi</p>
                    <div
                        class="mt-2 h-3 overflow-hidden rounded-full bg-slate-200"
                        role="progressbar"
                        :aria-valuenow="persen"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        :aria-label="`${persen} persen wali sudah dikirimi`"
                    >
                        <div class="h-full rounded-full bg-aksen-gelap" :style="{ width: persen + '%' }" />
                    </div>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <button type="button" :class="kelasTombolUtama" :disabled="belumDikirim.length === 0" @click="kirimBerikutnya">
                            <Send class="size-5" aria-hidden="true" /> Kirim ke wali berikutnya
                        </button>
                        <button v-if="!selesai" type="button" :class="kelasTombolTepi" @click="selesaikan">
                            <CircleCheck class="size-5" aria-hidden="true" /> Selesaikan broadcast
                        </button>
                    </div>
                </div>

                <div class="flex items-start gap-2 rounded-lg bg-blue-50 p-3 text-base text-blue-900 ring-1 ring-blue-200">
                    <Info class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                    <p>
                        Tombol di bawah membuka WhatsApp dengan pesan yang sudah terisi. Anda tetap menekan kirim di WhatsApp.
                        "Terkirim" berarti tautannya sudah dibuka, bukan jaminan pesan sampai.
                    </p>
                </div>

                <div v-if="pesanBlokir" role="alert" class="flex items-start gap-2 rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
                    <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                    <p>{{ pesanBlokir }}</p>
                </div>

                <ul class="divide-y divide-slate-200 rounded-2xl bg-white ring-1 ring-slate-200">
                    <li v-for="w in wali" :key="w.id" class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="text-base font-semibold text-slate-900">{{ w.nama }}</p>
                            <p class="text-base text-slate-600">{{ w.no_wa }} · Anak: {{ w.anak.join(', ') }}</p>
                            <p v-if="w.dikirim_pada" class="mt-1 inline-flex items-center gap-1.5 text-base font-semibold text-green-800">
                                <CircleCheck class="size-5" aria-hidden="true" /> Terkirim · {{ waktuKirim(w) }}
                            </p>
                            <p v-else class="mt-1 inline-flex items-center gap-1.5 text-base font-medium text-slate-700">
                                <Clock class="size-5" aria-hidden="true" /> Belum dikirim
                            </p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex h-11 shrink-0 items-center gap-2 rounded-lg px-4 text-base font-semibold"
                            :class="w.dikirim_pada
                                ? 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50'
                                : 'bg-aksen-gelap text-white hover:bg-aksen'"
                            :aria-label="`${w.dikirim_pada ? 'Kirim lagi' : 'Kirim via WhatsApp'} ke ${w.nama}`"
                            @click="kirim(w)"
                        >
                            <Send class="size-4" aria-hidden="true" />
                            {{ w.dikirim_pada ? 'Kirim lagi' : 'Kirim via WhatsApp' }}
                        </button>
                    </li>
                </ul>
            </section>

            <aside class="space-y-4">
                <h3 class="text-lg font-bold text-slate-900">Contoh pesan</h3>
                <PratinjauWa :pesan="contoh" />
                <button
                    v-if="!selesai"
                    type="button"
                    class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg border border-red-300 bg-white px-5 text-base font-semibold text-red-800 hover:bg-red-50"
                    @click="hapus"
                >
                    <Trash2 class="size-5" aria-hidden="true" /> Hapus draf
                </button>
            </aside>
        </div>
    </div>
</template>
