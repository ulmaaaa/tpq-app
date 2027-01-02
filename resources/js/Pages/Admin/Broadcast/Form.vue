<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import FormField from '../../../Components/FormField.vue';
import PratinjauWa from '../../../Components/PratinjauWa.vue';
import { susunPesan } from '../../../broadcast';
import { bacaDari, kelasInput, kelasTombolTepi, kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    namaTpq: String,
    pengumuman: Object,
    daftarKelas: Array,
    jumlahSemua: Number,
});

const BATAS_ISI = 1000;

const ubah = computed(() => !!props.pengumuman);
const p = props.pengumuman;

const form = useForm({
    judul: p?.judul ?? '',
    isi: p?.isi ?? '',
    sasaran: p?.sasaran ?? 'semua',
    kelas_id: p?.kelas_id ?? '',
    lanjut: false,
});

// Pratinjau memakai contoh wali; nama sebenarnya diisi per wali saat dikirim.
const pratinjau = computed(() =>
    susunPesan({
        judul: form.judul || '(judul pesan)',
        isi: form.isi || '(isi pesan)',
        namaWali: '(nama wali)',
        hubungan: 'wali',
        namaTpq: props.namaTpq,
    }),
);

const sisa = computed(() => BATAS_ISI - form.isi.length);

const simpan = (lanjut) => {
    form.transform((d) => ({ ...d, lanjut, kelas_id: d.sasaran === 'kelas' ? d.kelas_id : undefined }));

    if (ubah.value) {
        form.put(`/admin/broadcast/${p.id}`);
    } else {
        form.post('/admin/broadcast');
    }
};

const adaGalat = computed(() => Object.keys(form.errors).length > 0);
const page = usePage();
const batal = computed(() => bacaDari(page.url) ?? (ubah.value ? `/admin/broadcast/${p.id}` : '/admin/broadcast'));
</script>

<template>
    <Head :title="judul" />

    <form class="mx-auto grid max-w-5xl gap-5 lg:grid-cols-2" novalidate @submit.prevent="simpan(true)">
        <div class="space-y-5">
            <p class="text-base text-slate-700">Kolom bertanda <span class="font-semibold">*</span> wajib diisi.</p>

            <div v-if="adaGalat" role="alert" class="rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
                Ada isian yang perlu diperbaiki. Lihat pesan merah di bawah kolom yang bersangkutan.
            </div>

            <section class="space-y-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <FormField label="Judul" untuk="judul" :error="form.errors.judul" wajib>
                    <input id="judul" v-model="form.judul" type="text" maxlength="150" :class="kelasInput" autofocus />
                </FormField>

                <FormField
                    label="Isi pesan"
                    untuk="isi"
                    :error="form.errors.isi"
                    :hint="sisa >= 0 ? `Sisa ${sisa} huruf.` : ''"
                    wajib
                >
                    <textarea id="isi" v-model="form.isi" rows="6" :class="[kelasInput, '!h-auto py-2']" />
                </FormField>
                <p v-if="sisa < 0" class="-mt-2 text-base text-red-800" role="alert">
                    Kelebihan {{ -sisa }} huruf. Persingkat pesan agar mudah dibuka di WhatsApp.
                </p>

                <fieldset>
                    <legend class="mb-1 text-base font-medium text-slate-800">Sasaran <span class="text-red-800" aria-hidden="true">*</span></legend>
                    <div class="space-y-2">
                        <label class="flex min-h-11 items-center gap-3 text-base text-slate-900">
                            <input v-model="form.sasaran" type="radio" value="semua" class="size-5 accent-[#6D28D9]" />
                            Semua wali ({{ jumlahSemua }} wali dari murid aktif)
                        </label>
                        <label class="flex min-h-11 items-center gap-3 text-base text-slate-900">
                            <input v-model="form.sasaran" type="radio" value="kelas" class="size-5 accent-[#6D28D9]" />
                            Wali kelas tertentu
                        </label>
                    </div>
                    <div v-if="form.sasaran === 'kelas'" class="mt-2">
                        <FormField label="Kelas" untuk="kelas_id" :error="form.errors.kelas_id" wajib>
                            <select id="kelas_id" v-model="form.kelas_id" :class="kelasInput">
                                <option value="" disabled>Pilih kelas</option>
                                <option v-for="k in daftarKelas" :key="k.id" :value="k.id">{{ k.nama_kelas }}</option>
                            </select>
                        </FormField>
                    </div>
                    <p v-else-if="form.errors.kelas_id" class="mt-1 text-base text-red-800" role="alert">{{ form.errors.kelas_id }}</p>
                </fieldset>
            </section>
        </div>

        <div class="space-y-5 lg:pt-8">
            <section class="space-y-3">
                <h2 class="text-lg font-bold text-slate-900">Pratinjau di WhatsApp</h2>
                <PratinjauWa :pesan="pratinjau" />
                <p class="text-base text-slate-600">
                    Sapaan dan nama wali menyesuaikan tiap penerima. Satu wali yang punya dua anak hanya menerima satu pesan.
                </p>
            </section>

            <div class="flex flex-wrap justify-end gap-3">
                <Link :href="batal" :class="kelasTombolTepi">Batal</Link>
                <button type="button" :class="kelasTombolTepi" :disabled="form.processing" @click="simpan(false)">Simpan draf</button>
                <button type="submit" :class="kelasTombolUtama" :disabled="form.processing">
                    {{ form.processing ? 'Menyimpan…' : 'Lanjut ke daftar kirim' }}
                </button>
            </div>
        </div>
    </form>
</template>
