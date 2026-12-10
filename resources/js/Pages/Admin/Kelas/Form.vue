<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormField from '../../../Components/FormField.vue';
import { kelasInput, kelasTombolTepi, kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    kelas: Object,
    tahunBawaan: String,
    daftarGuru: Array,
});

const ubah = computed(() => !!props.kelas);
const k = props.kelas;

const form = useForm({
    nama_kelas: k?.nama_kelas ?? '',
    tahun_ajaran: k?.tahun_ajaran ?? props.tahunBawaan,
    guru_id: k?.guru_id ?? '',
});

const simpan = () => {
    if (ubah.value) {
        form.put(`/admin/guru/kelas/${k.id}`);
    } else {
        form.post('/admin/guru/kelas');
    }
};

const adaGalat = computed(() => Object.keys(form.errors).length > 0);
</script>

<template>
    <Head :title="judul" />

    <form class="mx-auto max-w-2xl space-y-5" novalidate @submit.prevent="simpan">
        <p class="text-base text-slate-700">Kolom bertanda <span class="font-semibold">*</span> wajib diisi.</p>

        <div v-if="adaGalat" role="alert" class="rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
            Ada isian yang perlu diperbaiki. Lihat pesan merah di bawah kolom yang bersangkutan.
        </div>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div class="grid gap-4 md:grid-cols-2">
                <FormField label="Nama kelas" untuk="nama_kelas" :error="form.errors.nama_kelas" wajib>
                    <input id="nama_kelas" v-model="form.nama_kelas" type="text" maxlength="50" :class="kelasInput" autofocus />
                </FormField>
                <FormField label="Tahun ajaran" untuk="tahun_ajaran" :error="form.errors.tahun_ajaran" hint="Dua tahun berurutan, contoh: 2026/2027." wajib>
                    <input id="tahun_ajaran" v-model="form.tahun_ajaran" type="text" maxlength="9" inputmode="numeric" :class="kelasInput" />
                </FormField>
                <div class="md:col-span-2">
                    <FormField
                        label="Guru pengampu"
                        untuk="guru_id"
                        :error="form.errors.guru_id"
                        hint="Satu guru mengampu satu kelas. Guru yang sudah mengampu kelas lain tidak bisa dipilih."
                    >
                        <select id="guru_id" v-model="form.guru_id" :class="kelasInput">
                            <option value="">Belum ada guru pengampu</option>
                            <option v-for="g in daftarGuru" :key="g.id" :value="g.id" :disabled="!!g.kelas_lain">
                                {{ g.nama }}{{ g.kelas_lain ? ` (sudah mengampu ${g.kelas_lain})` : '' }}
                            </option>
                        </select>
                    </FormField>
                </div>
            </div>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <Link :href="ubah ? `/admin/guru/kelas/${k.id}` : '/admin/guru/kelas'" :class="kelasTombolTepi">Batal</Link>
            <button type="submit" :class="kelasTombolUtama" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan…' : ubah ? 'Simpan perubahan' : 'Simpan kelas' }}
            </button>
        </div>
    </form>
</template>
