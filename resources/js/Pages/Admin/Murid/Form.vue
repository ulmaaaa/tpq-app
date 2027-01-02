<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CircleCheck, Info } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import FormWali from '../../../Components/FormWali.vue';
import { bacaDari, kelasInput, kelasTombolTepi, kelasTombolUtama, labelHubungan } from '../../../ui';

const page = usePage();
// Batal kembali ke halaman asal (?dari=...), mis. dashboard.
const batal = computed(() => bacaDari(page.url) ?? (ubah.value ? `/admin/murid/${m.id}` : '/admin/murid'));

const props = defineProps({
    judul: String,
    murid: Object,
    wali: Object,
    anakLain: { type: Array, default: () => [] },
    daftarKelas: Array,
    daftarWali: Array,
    nisSaran: String,
    hariIni: String,
});

const ubah = computed(() => !!props.murid);
const m = props.murid;

const form = useForm({
    nis: m?.nis ?? props.nisSaran ?? '',
    nama: m?.nama ?? '',
    jenis_kelamin: m?.jenis_kelamin ?? '',
    tempat_lahir: m?.tempat_lahir ?? '',
    tanggal_lahir: m?.tanggal_lahir ?? '',
    alamat: m?.alamat ?? '',
    tanggal_masuk: m?.tanggal_masuk ?? props.hariIni,
    status: m?.status ?? 'aktif',
    kelas_id: m?.kelas_id ?? '',
    // Saat mengubah murid, bawaannya mengubah data wali yang sekarang ('ubah').
    wali_mode: props.murid ? 'ubah' : 'pilih',
    wali_murid_id: m?.wali_murid_id ?? '',
});

// Dua kumpulan isian terpisah, agar "tambah wali baru" tidak terisi data wali yang sekarang.
const waliSaatIni = reactive({
    nama: props.wali?.nama ?? '',
    hubungan: props.wali?.hubungan ?? 'ayah',
    no_wa: props.wali?.no_wa ?? '',
    alamat: props.wali?.alamat ?? '',
    pekerjaan: props.wali?.pekerjaan ?? '',
});
const waliBaru = reactive({ nama: '', hubungan: 'ayah', no_wa: '', alamat: '', pekerjaan: '' });

const pilihanWali = computed(() => [
    ...(ubah.value ? [{ nilai: 'ubah', label: 'Ubah data wali saat ini' }] : []),
    { nilai: 'pilih', label: ubah.value ? 'Ganti ke wali lain' : 'Pilih wali yang sudah ada' },
    { nilai: 'baru', label: 'Tambah wali baru' },
]);

const simpan = () => {
    // Hanya kirim bagian wali yang dipakai sesuai pilihan.
    form.transform((d) => ({
        ...d,
        wali: d.wali_mode === 'ubah' ? { ...waliSaatIni } : d.wali_mode === 'baru' ? { ...waliBaru } : undefined,
        wali_murid_id: d.wali_mode === 'pilih' ? d.wali_murid_id : undefined,
    }));

    if (ubah.value) {
        form.put(`/admin/murid/${m.id}`);
    } else {
        form.post('/admin/murid');
    }
};

const adaGalat = computed(() => Object.keys(form.errors).length > 0);
</script>

<template>
    <Head :title="judul" />

    <form class="mx-auto max-w-4xl space-y-5" novalidate @submit.prevent="simpan">
        <p class="text-base text-slate-700">Kolom bertanda <span class="font-semibold">*</span> wajib diisi.</p>

        <div v-if="adaGalat" role="alert" class="rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
            Ada isian yang perlu diperbaiki. Lihat pesan merah di bawah kolom yang bersangkutan.
        </div>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="mb-4 text-lg font-bold text-slate-900">Data murid</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <FormField label="NIS" untuk="nis" :error="form.errors.nis" wajib>
                    <input id="nis" v-model="form.nis" type="text" maxlength="20" :class="kelasInput" />
                </FormField>
                <FormField label="Nama lengkap" untuk="nama" :error="form.errors.nama" wajib>
                    <input id="nama" v-model="form.nama" type="text" maxlength="100" :class="kelasInput" autofocus />
                </FormField>
                <FormField label="Jenis kelamin" untuk="jenis_kelamin" :error="form.errors.jenis_kelamin" wajib>
                    <select id="jenis_kelamin" v-model="form.jenis_kelamin" :class="kelasInput">
                        <option value="" disabled>Pilih jenis kelamin</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </FormField>
                <FormField label="Tanggal masuk" untuk="tanggal_masuk" :error="form.errors.tanggal_masuk" wajib>
                    <input id="tanggal_masuk" v-model="form.tanggal_masuk" type="date" :max="hariIni" :class="kelasInput" />
                </FormField>
                <FormField label="Tempat lahir" untuk="tempat_lahir" :error="form.errors.tempat_lahir">
                    <input id="tempat_lahir" v-model="form.tempat_lahir" type="text" maxlength="100" :class="kelasInput" />
                </FormField>
                <FormField label="Tanggal lahir" untuk="tanggal_lahir" :error="form.errors.tanggal_lahir">
                    <input id="tanggal_lahir" v-model="form.tanggal_lahir" type="date" :max="hariIni" :class="kelasInput" />
                </FormField>
                <div class="md:col-span-2">
                    <FormField label="Alamat" untuk="alamat" :error="form.errors.alamat">
                        <textarea id="alamat" v-model="form.alamat" rows="2" maxlength="500" :class="[kelasInput, '!h-auto py-2']" />
                    </FormField>
                </div>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="mb-4 text-lg font-bold text-slate-900">Kelas dan status</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <FormField label="Kelas" untuk="kelas_id" :error="form.errors.kelas_id" hint="Boleh dikosongkan dan diisi nanti.">
                    <select id="kelas_id" v-model="form.kelas_id" :class="kelasInput">
                        <option value="">Belum ada kelas</option>
                        <option v-for="k in daftarKelas" :key="k.id" :value="k.id">{{ k.nama_kelas }}</option>
                    </select>
                </FormField>
                <FormField label="Status" untuk="status" :error="form.errors.status" wajib>
                    <select id="status" v-model="form.status" :class="kelasInput">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                        <option value="lulus">Lulus</option>
                    </select>
                </FormField>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="mb-3 text-lg font-bold text-slate-900">Wali murid</h2>

            <div role="radiogroup" aria-label="Cara mengisi wali murid" class="mb-4 flex flex-wrap gap-2">
                <button
                    v-for="p in pilihanWali"
                    :key="p.nilai"
                    type="button"
                    role="radio"
                    :aria-checked="form.wali_mode === p.nilai"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg border-2 px-4 text-base font-semibold"
                    :class="form.wali_mode === p.nilai
                        ? 'border-aksen-gelap bg-aksen-lembut text-aksen-gelap'
                        : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50'"
                    @click="form.wali_mode = p.nilai"
                >
                    <CircleCheck v-if="form.wali_mode === p.nilai" class="size-5" aria-hidden="true" />
                    {{ p.label }}
                </button>
            </div>

            <template v-if="form.wali_mode === 'ubah'">
                <div v-if="anakLain.length" class="mb-4 flex items-start gap-2 rounded-lg bg-blue-50 p-3 text-base text-blue-900 ring-1 ring-blue-200">
                    <Info class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                    <p>Wali ini juga wali dari {{ anakLain.join(', ') }}. Perubahan data wali di sini berlaku untuk mereka juga.</p>
                </div>
                <FormWali v-model="waliSaatIni" :errors="form.errors" />
            </template>

            <FormField v-else-if="form.wali_mode === 'pilih'" label="Pilih wali" untuk="wali_murid_id" :error="form.errors.wali_murid_id" wajib>
                <select id="wali_murid_id" v-model="form.wali_murid_id" :class="kelasInput">
                    <option value="" disabled>Pilih wali murid</option>
                    <option v-for="w in daftarWali" :key="w.id" :value="w.id">
                        {{ w.nama }} ({{ labelHubungan[w.hubungan] }}) – {{ w.no_wa }}
                    </option>
                </select>
            </FormField>

            <FormWali v-else v-model="waliBaru" :errors="form.errors" />
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <Link :href="batal" :class="kelasTombolTepi">Batal</Link>
            <button type="submit" :class="kelasTombolUtama" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan…' : ubah ? 'Simpan perubahan' : 'Simpan murid' }}
            </button>
        </div>
    </form>
</template>
