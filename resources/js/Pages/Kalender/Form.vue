<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import FormField from '../../Components/FormField.vue';
import { bacaDari, kelasInput, kelasTombolTepi, kelasTombolUtama } from '../../ui';

const props = defineProps({
    judul: String,
    kegiatan: Object,
    tanggalAwal: String,
});

const page = usePage();
const ubah = computed(() => !!props.kegiatan);
const k = props.kegiatan;

const form = useForm({
    judul: k?.judul ?? '',
    jenis: k?.jenis ?? 'kegiatan',
    jam_mulai: k?.jam_mulai ?? '',
    jam_selesai: k?.jam_selesai ?? '',
    deskripsi: k?.deskripsi ?? '',
    tanggal_mulai: k?.tanggal_mulai ?? props.tanggalAwal ?? '',
    tanggal_selesai: k?.tanggal_selesai ?? '',
    lokasi: k?.lokasi ?? '',
});

const simpan = () => {
    if (ubah.value) {
        form.put(`/admin/kalender/kegiatan/${k.id}`);
    } else {
        form.post('/admin/kalender/kegiatan');
    }
};

const batal = computed(() => bacaDari(page.url) ?? '/admin/kalender');
const adaGalat = computed(() => Object.keys(form.errors).length > 0);
</script>

<template>
    <Head :title="judul" />

    <form class="mx-auto max-w-2xl space-y-5" novalidate @submit.prevent="simpan">
        <p class="text-base text-slate-700">Kolom bertanda <span class="font-semibold">*</span> wajib diisi.</p>

        <div v-if="adaGalat" role="alert" class="rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
            Ada isian yang perlu diperbaiki. Lihat pesan merah di bawah kolom yang bersangkutan.
        </div>

        <section class="space-y-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <FormField label="Judul kegiatan" untuk="judul" :error="form.errors.judul" wajib>
                <input id="judul" v-model="form.judul" type="text" maxlength="150" :class="kelasInput" autofocus />
            </FormField>

            <FormField label="Jenis agenda" untuk="jenis" :error="form.errors.jenis" wajib>
                <select id="jenis" v-model="form.jenis" :class="kelasInput">
                    <option value="ujian">Ujian</option>
                    <option value="kegiatan">Kegiatan</option>
                    <option value="rapat">Rapat</option>
                </select>
            </FormField>

            <div class="grid gap-4 md:grid-cols-2">
                <FormField label="Jam mulai" untuk="jam_mulai" :error="form.errors.jam_mulai" hint="Boleh dikosongkan.">
                    <input id="jam_mulai" v-model="form.jam_mulai" type="time" :class="kelasInput" />
                </FormField>
                <FormField label="Jam selesai" untuk="jam_selesai" :error="form.errors.jam_selesai" hint="Boleh dikosongkan.">
                    <input id="jam_selesai" v-model="form.jam_selesai" type="time" :class="kelasInput" />
                </FormField>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <FormField label="Tanggal mulai" untuk="tanggal_mulai" :error="form.errors.tanggal_mulai" wajib>
                    <input id="tanggal_mulai" v-model="form.tanggal_mulai" type="date" :class="kelasInput" />
                </FormField>
                <FormField
                    label="Tanggal selesai"
                    untuk="tanggal_selesai"
                    :error="form.errors.tanggal_selesai"
                    hint="Kosongkan bila kegiatan hanya satu hari."
                >
                    <input id="tanggal_selesai" v-model="form.tanggal_selesai" type="date" :min="form.tanggal_mulai || undefined" :class="kelasInput" />
                </FormField>
            </div>

            <FormField label="Lokasi" untuk="lokasi" :error="form.errors.lokasi" hint="Boleh dikosongkan.">
                <input id="lokasi" v-model="form.lokasi" type="text" maxlength="150" :class="kelasInput" />
            </FormField>

            <FormField label="Deskripsi" untuk="deskripsi" :error="form.errors.deskripsi" hint="Boleh dikosongkan.">
                <textarea id="deskripsi" v-model="form.deskripsi" rows="4" maxlength="1000" :class="[kelasInput, '!h-auto py-2']" />
            </FormField>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <Link :href="batal" :class="kelasTombolTepi">Batal</Link>
            <button type="submit" :class="kelasTombolUtama" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan…' : ubah ? 'Simpan perubahan' : 'Simpan kegiatan' }}
            </button>
        </div>
    </form>
</template>
