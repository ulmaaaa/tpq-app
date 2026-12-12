<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import FormField from '../../../Components/FormField.vue';
import { kelasInput, kelasTombolTepi, kelasTombolUtama, tautanDari } from '../../../ui';

const props = defineProps({
    judul: String,
    wali: Object,
    anak: Array,
});

const page = usePage();
const ubah = computed(() => !!props.wali);
const w = props.wali;

const form = useForm({
    nama: w?.nama ?? '',
    hubungan: w?.hubungan ?? 'ayah',
    no_wa: w?.no_wa ?? '',
    alamat: w?.alamat ?? '',
    pekerjaan: w?.pekerjaan ?? '',
});

const simpan = () => {
    if (ubah.value) {
        form.put(`/admin/wali-murid/${w.id}`);
    } else {
        form.post('/admin/wali-murid');
    }
};

const adaGalat = computed(() => Object.keys(form.errors).length > 0);
</script>

<template>
    <Head :title="judul" />

    <form class="mx-auto max-w-3xl space-y-5" novalidate @submit.prevent="simpan">
        <p class="text-base text-slate-700">Kolom bertanda <span class="font-semibold">*</span> wajib diisi.</p>

        <div v-if="adaGalat" role="alert" class="rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
            Ada isian yang perlu diperbaiki. Lihat pesan merah di bawah kolom yang bersangkutan.
        </div>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div class="grid gap-4 md:grid-cols-2">
                <FormField label="Nama wali" untuk="nama" :error="form.errors.nama" wajib>
                    <input id="nama" v-model="form.nama" type="text" maxlength="100" :class="kelasInput" autofocus />
                </FormField>
                <FormField label="Hubungan dengan murid" untuk="hubungan" :error="form.errors.hubungan" wajib>
                    <select id="hubungan" v-model="form.hubungan" :class="kelasInput">
                        <option value="ayah">Ayah</option>
                        <option value="ibu">Ibu</option>
                        <option value="wali">Wali</option>
                    </select>
                </FormField>
                <FormField
                    label="Nomor WhatsApp"
                    untuk="no_wa"
                    :error="form.errors.no_wa"
                    hint="Dipakai untuk mengirim pengumuman. Contoh: 081234567890."
                    wajib
                >
                    <input id="no_wa" v-model="form.no_wa" type="tel" inputmode="tel" maxlength="20" :class="kelasInput" />
                </FormField>
                <FormField label="Pekerjaan" untuk="pekerjaan" :error="form.errors.pekerjaan">
                    <input id="pekerjaan" v-model="form.pekerjaan" type="text" maxlength="100" :class="kelasInput" />
                </FormField>
                <div class="md:col-span-2">
                    <FormField label="Alamat" untuk="alamat" :error="form.errors.alamat">
                        <textarea id="alamat" v-model="form.alamat" rows="2" maxlength="500" :class="[kelasInput, '!h-auto py-2']" />
                    </FormField>
                </div>
            </div>
        </section>

        <section v-if="ubah" class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="text-lg font-bold text-slate-900">Anak di TPQ</h2>
            <p v-if="anak.length === 0" class="mt-2 text-base text-slate-600">
                Belum ada murid yang terhubung. Hubungkan lewat formulir murid (pilih wali ini).
            </p>
            <ul v-else class="mt-2 divide-y divide-slate-200">
                <li v-for="a in anak" :key="a.id" class="flex items-center justify-between gap-3 py-2">
                    <span class="text-base text-slate-900">{{ a.nama }} <span class="text-slate-600">(NIS {{ a.nis }})</span></span>
                    <Link :href="tautanDari(`/admin/murid/${a.id}`, page.url)" class="inline-flex min-h-11 items-center text-base font-semibold text-aksen-gelap underline">Lihat detail murid</Link>
                </li>
            </ul>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <Link :href="ubah ? `/admin/wali-murid/${w.id}` : '/admin/wali-murid'" :class="kelasTombolTepi">Batal</Link>
            <button type="submit" :class="kelasTombolUtama" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan…' : ubah ? 'Simpan perubahan' : 'Simpan wali' }}
            </button>
        </div>
    </form>
</template>
