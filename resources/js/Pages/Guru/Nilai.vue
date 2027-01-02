<script setup>
import { konfirmasi } from '../../konfirmasi';
import TabHalaman from '../../Components/TabHalaman.vue';
import { tabNilai } from '../../nilai';
import { computed, reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, CircleAlert, Clock } from 'lucide-vue-next';

const props = defineProps({
    judul: String,
    kelas: Object,
    materi: Array,
    jenisList: Array,
    filter: Object,
    hariIni: String,
    kkm: Number,
    murid: Array,
});

const labelJenis = { harian: 'Harian', ujian: 'Ujian', hafalan: 'Hafalan' };

const baris = reactive(
    (props.murid ?? []).map((m) => ({
        id: m.id,
        nama: m.nama,
        nis: m.nis,
        nilai: m.nilai ?? '',
        catatan: m.catatan ?? '',
    })),
);

const potret = () => JSON.stringify(baris.map((b) => [b.id, String(b.nilai), b.catatan]));
const awal = ref(potret());
const kotor = computed(() => potret() !== awal.value);

const terisi = computed(() => baris.filter((b) => b.nilai !== '' && b.nilai !== null).length);

// Lulus bila nilai >= KKM (70). Status ditampilkan dengan ikon + teks.
const statusNilai = (nilai) => {
    if (nilai === '' || nilai === null || Number.isNaN(Number(nilai))) return null;
    return Number(nilai) >= props.kkm ? 'lulus' : 'ulang';
};

const form = useForm({
    materi_id: props.filter?.materi_id,
    jenis: props.filter?.jenis,
    tanggal: props.filter?.tanggal,
    items: [],
});

const pesanLokal = ref('');
const pesanServer = computed(() => Object.values(form.errors)[0] ?? '');

const ganti = async (kunci, e) => {
    if (kotor.value && !(await konfirmasi('Nilai yang Anda ketik belum disimpan dan akan hilang jika pilihan diganti. Lanjutkan?', { judul: 'Nilai belum disimpan', ya: 'Ya, lanjutkan' }))) {
        e.target.value = props.filter[kunci];
        return;
    }
    if (!e.target.value) return;
    router.get('/guru/nilai', { ...props.filter, [kunci]: e.target.value }, { preserveState: false });
};

const simpan = () => {
    const diisi = baris.filter((b) => b.nilai !== '' && b.nilai !== null);

    if (diisi.length === 0) {
        pesanLokal.value = 'Belum ada nilai yang diisi. Isi nilai minimal satu murid, lalu tekan Simpan nilai.';
        return;
    }

    const salah = diisi.find((b) => Number.isNaN(Number(b.nilai)) || Number(b.nilai) < 0 || Number(b.nilai) > 100);
    if (salah) {
        pesanLokal.value = `Nilai ${salah.nama} harus antara 0 sampai 100. Perbaiki angkanya, lalu simpan lagi.`;
        document.getElementById(`nilai-${salah.id}`)?.scrollIntoView({ block: 'center' });
        return;
    }

    pesanLokal.value = '';
    form.items = diisi.map((b) => ({
        murid_id: b.id,
        nilai: Number(b.nilai),
        catatan: b.catatan.trim() || null,
    }));
    form.post('/guru/nilai', {
        preserveScroll: 'errors',
        onSuccess: () => {
            awal.value = potret();
        },
    });
};
</script>

<template>
    <Head title="Nilai" />
    <TabHalaman :tab="tabNilai" aktif="input" />

    <div v-if="!kelas" class="rounded-2xl bg-white p-6 ring-1 ring-slate-200">
        <h2 class="text-xl font-bold text-slate-900">Belum ada kelas</h2>
        <p class="mt-2 text-base text-slate-600">Anda belum ditugaskan ke kelas mana pun. Hubungi Admin.</p>
    </div>

    <div v-else class="space-y-4">
        <section class="grid grid-cols-2 gap-3">
            <p class="col-span-2 justify-self-start rounded-lg bg-aksen-lembut px-3 py-2 text-base font-semibold text-aksen-gelap">{{ kelas.nama_kelas }}</p>

            <div>
                <label for="materi" class="block text-base font-medium text-slate-800">Materi</label>
                <select
                    id="materi"
                    :value="filter.materi_id"
                    class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-base focus:border-aksen focus:outline-2 focus:outline-aksen"
                    @change="ganti('materi_id', $event)"
                >
                    <option v-for="m in materi" :key="m.id" :value="m.id">{{ m.nama_materi }}</option>
                </select>
            </div>

            <div class="order-1 col-span-2">
                <label for="jenis" class="block text-base font-medium text-slate-800">Jenis penilaian</label>
                <select
                    id="jenis"
                    :value="filter.jenis"
                    class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-base focus:border-aksen focus:outline-2 focus:outline-aksen"
                    @change="ganti('jenis', $event)"
                >
                    <option v-for="j in jenisList" :key="j" :value="j">{{ labelJenis[j] }}</option>
                </select>
            </div>

            <div>
                <label for="tanggal" class="block text-base font-medium text-slate-800">Tanggal</label>
                <input
                    id="tanggal"
                    type="date"
                    :value="filter.tanggal"
                    :max="hariIni"
                    class="mt-1 h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-aksen focus:outline-2 focus:outline-aksen"
                    @change="ganti('tanggal', $event)"
                />
            </div>

            <p class="order-2 col-span-2 text-base text-slate-700">
                Nilai {{ kkm }} ke atas berstatus <strong>Lulus</strong>, di bawahnya <strong>Perlu ulang</strong>.
                {{ terisi }} dari {{ baris.length }} terisi.
            </p>
        </section>

        <div v-if="pesanLokal || pesanServer" role="alert" class="flex items-start gap-2 rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
            <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <p>{{ pesanLokal || pesanServer }}</p>
        </div>

        <ul class="space-y-3">
            <li v-for="b in baris" :key="b.id" class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate text-base font-semibold text-slate-900">{{ b.nama }}</p>
                        <p v-if="statusNilai(b.nilai) === 'lulus'" class="flex items-center gap-1.5 text-base text-green-800"><Check class="size-5" aria-hidden="true" /> Lulus</p>
                        <p v-else-if="statusNilai(b.nilai) === 'ulang'" class="flex items-center gap-1.5 text-base text-orange-800"><Clock class="size-5" aria-hidden="true" /> Perlu ulang</p>
                    </div>
                    <div class="shrink-0">
                        <label :for="`nilai-${b.id}`" class="sr-only">Nilai {{ b.nama }}</label>
                        <input
                            :id="`nilai-${b.id}`"
                            v-model="b.nilai"
                            type="number"
                            inputmode="decimal"
                            min="0"
                            max="100"
                            step="0.01"
                            placeholder="0–100"
                            class="h-12 w-20 rounded-xl border border-slate-300 px-3 text-right text-base focus:border-aksen focus:outline-2 focus:outline-aksen"
                        />
                    </div>
                </div>

                <input
                    v-if="statusNilai(b.nilai)"
                    v-model="b.catatan"
                    type="text"
                    maxlength="255"
                    :aria-label="`Catatan untuk ${b.nama}`"
                    placeholder="Catatan, misalnya Iqro 2 halaman 15 (boleh dikosongkan)"
                    class="mt-3 h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-aksen focus:outline-2 focus:outline-aksen"
                />
            </li>
        </ul>

        <div class="sticky bottom-[72px] z-10 -mx-4 border-t border-slate-200 bg-white px-4 py-3">
            <button
                type="button"
                class="h-12 w-full rounded-lg bg-aksen-gelap text-base font-semibold text-white hover:bg-aksen disabled:opacity-60"
                :disabled="form.processing"
                @click="simpan"
            >
                {{ form.processing ? 'Menyimpan…' : 'Simpan nilai' }}
            </button>
        </div>
    </div>
</template>
