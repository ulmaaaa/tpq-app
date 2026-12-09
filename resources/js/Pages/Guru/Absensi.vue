<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, CircleX, FileText, Info, Thermometer } from 'lucide-vue-next';
import { tanggalPanjang } from '../../format';

const props = defineProps({
    judul: String,
    kelas: Object,
    tanggal: String,
    hariIni: String,
    sudahDiisi: Boolean,
    murid: Array,
});

// Setiap pilihan status memakai ikon + teks, bukan hanya warna.
const pilihan = [
    { nilai: 'hadir', label: 'Hadir', ikon: CircleCheck, aktif: 'border-green-700 bg-green-700 text-white' },
    { nilai: 'izin', label: 'Izin', ikon: FileText, aktif: 'border-blue-700 bg-blue-700 text-white' },
    { nilai: 'sakit', label: 'Sakit', ikon: Thermometer, aktif: 'border-amber-700 bg-amber-700 text-white' },
    { nilai: 'alpa', label: 'Alpa', ikon: CircleX, aktif: 'border-red-700 bg-red-700 text-white' },
];

const baris = reactive(
    (props.murid ?? []).map((m) => ({
        id: m.id,
        nama: m.nama,
        nis: m.nis,
        status: m.status ?? null,
        keterangan: m.keterangan ?? '',
    })),
);

const jumlah = computed(() => {
    const h = { hadir: 0, izin: 0, sakit: 0, alpa: 0, belum: 0 };
    for (const b of baris) h[b.status ?? 'belum']++;
    return h;
});

const pesanLokal = ref('');
const form = useForm({ tanggal: props.tanggal, items: [] });
const pesanServer = computed(() => Object.values(form.errors)[0] ?? '');

// Mengisi Hadir hanya untuk murid yang belum dipilih; pilihan Izin/Sakit/Alpa tidak ditimpa.
const tandaiSemuaHadir = () => {
    baris.forEach((b) => {
        if (!b.status) b.status = 'hadir';
    });
    pesanLokal.value = '';
};

const pilih = (b, nilai) => {
    b.status = nilai;
    pesanLokal.value = '';
};

const ubahTanggal = (e) => {
    if (!e.target.value) return;
    router.get('/guru/absensi', { tanggal: e.target.value }, { preserveState: false });
};

const simpan = () => {
    if (jumlah.value.belum > 0) {
        pesanLokal.value = `Masih ada ${jumlah.value.belum} murid yang belum dipilih statusnya. Pilih Hadir, Izin, Sakit, atau Alpa, atau tekan "Tandai semua hadir".`;
        const pertama = baris.find((b) => !b.status);
        document.getElementById(`murid-${pertama.id}`)?.scrollIntoView({ block: 'center' });
        return;
    }

    pesanLokal.value = '';
    form.items = baris.map((b) => ({
        murid_id: b.id,
        status: b.status,
        keterangan: b.status === 'hadir' ? null : b.keterangan.trim() || null,
    }));
    form.post('/guru/absensi', { preserveScroll: 'errors' });
};
</script>

<template>
    <Head title="Absensi" />

    <div v-if="!kelas" class="rounded-2xl bg-white p-6 ring-1 ring-slate-200">
        <h2 class="text-xl font-bold text-slate-900">Belum ada kelas</h2>
        <p class="mt-2 text-base text-slate-600">Anda belum ditugaskan ke kelas mana pun. Hubungi Admin.</p>
    </div>

    <div v-else class="space-y-4">
        <section class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
            <p class="text-base font-semibold text-slate-900">{{ kelas.nama_kelas }}</p>
            <label for="tanggal" class="mt-3 block text-base font-medium text-slate-800">Tanggal absensi</label>
            <input
                id="tanggal"
                type="date"
                :value="tanggal"
                :max="hariIni"
                class="mt-1 h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-aksen focus:outline-2 focus:outline-aksen"
                @change="ubahTanggal"
            />
            <p class="mt-1 text-base text-slate-600">{{ tanggalPanjang(tanggal) }}</p>
        </section>

        <div v-if="sudahDiisi" class="flex items-start gap-2 rounded-lg bg-blue-50 p-3 text-base text-blue-900 ring-1 ring-blue-200">
            <Info class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <p>Absensi tanggal ini sudah pernah disimpan. Menyimpan lagi akan memperbarui data sebelumnya, bukan menambah baru.</p>
        </div>

        <!-- Penghitung per status -->
        <section class="flex flex-wrap gap-2" aria-label="Jumlah per status">
            <span class="rounded-full bg-green-100 px-3 py-1 text-base font-semibold text-green-900">Hadir {{ jumlah.hadir }}</span>
            <span class="rounded-full bg-blue-100 px-3 py-1 text-base font-semibold text-blue-900">Izin {{ jumlah.izin }}</span>
            <span class="rounded-full bg-amber-100 px-3 py-1 text-base font-semibold text-amber-900">Sakit {{ jumlah.sakit }}</span>
            <span class="rounded-full bg-red-100 px-3 py-1 text-base font-semibold text-red-900">Alpa {{ jumlah.alpa }}</span>
            <span class="rounded-full bg-slate-200 px-3 py-1 text-base font-semibold text-slate-900">Belum {{ jumlah.belum }}</span>
        </section>

        <button
            type="button"
            class="flex h-12 w-full items-center justify-center gap-2 rounded-lg border-2 border-green-700 bg-white text-base font-semibold text-green-800 hover:bg-green-50"
            @click="tandaiSemuaHadir"
        >
            <CircleCheck class="size-5" aria-hidden="true" />
            Tandai semua hadir
        </button>

        <div v-if="pesanLokal || pesanServer" role="alert" class="flex items-start gap-2 rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
            <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <p>{{ pesanLokal || pesanServer }}</p>
        </div>

        <!-- Daftar murid -->
        <ul class="space-y-3">
            <li
                v-for="b in baris"
                :id="`murid-${b.id}`"
                :key="b.id"
                class="rounded-2xl bg-white p-4 ring-1"
                :class="pesanLokal && !b.status ? 'ring-2 ring-amber-600' : 'ring-slate-200'"
            >
                <p class="text-base font-semibold text-slate-900">{{ b.nama }}</p>
                <p class="text-base text-slate-600">NIS {{ b.nis }}</p>

                <div role="radiogroup" :aria-label="`Status ${b.nama}`" class="mt-3 grid grid-cols-4 gap-2">
                    <button
                        v-for="p in pilihan"
                        :key="p.nilai"
                        type="button"
                        role="radio"
                        :aria-checked="b.status === p.nilai"
                        class="flex min-h-14 flex-col items-center justify-center gap-0.5 rounded-lg border-2 px-1 text-base font-semibold"
                        :class="b.status === p.nilai ? p.aktif : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50'"
                        @click="pilih(b, p.nilai)"
                    >
                        <component :is="p.ikon" class="size-5" aria-hidden="true" />
                        {{ p.label }}
                    </button>
                </div>

                <input
                    v-if="b.status && b.status !== 'hadir'"
                    v-model="b.keterangan"
                    type="text"
                    maxlength="255"
                    :aria-label="`Keterangan untuk ${b.nama}`"
                    placeholder="Keterangan (boleh dikosongkan)"
                    class="mt-3 h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-aksen focus:outline-2 focus:outline-aksen"
                />
            </li>
        </ul>

        <!-- Tombol simpan di zona jempol, tepat di atas navigasi bawah -->
        <div class="sticky bottom-[72px] z-10 -mx-4 border-t border-slate-200 bg-white px-4 py-3">
            <button
                type="button"
                class="h-12 w-full rounded-lg bg-aksen-gelap text-base font-semibold text-white hover:bg-aksen disabled:opacity-60"
                :disabled="form.processing"
                @click="simpan"
            >
                {{ form.processing ? 'Menyimpan…' : sudahDiisi ? 'Perbarui absensi' : 'Simpan absensi' }}
            </button>
        </div>
    </div>
</template>
