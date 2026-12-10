<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, Info, KeyRound } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import { kelasInput, kelasTombolTepi, kelasTombolUtama } from '../../../ui';

const props = defineProps({
    judul: String,
    guru: Object,
});

const ubah = computed(() => !!props.guru);
const g = props.guru;
const punyaAkun = computed(() => !!g?.punya_akun);

const form = useForm({
    nama: g?.nama ?? '',
    no_hp: g?.no_hp ?? '',
    alamat: g?.alamat ?? '',
    status: g?.status ?? 'aktif',
    buat_akun: false,
    email: g?.email ?? '',
    password: '',
});

// Akun: sudah ada (selalu tampil) atau akan dibuat (bila kotak dicentang).
const tampilAkun = computed(() => punyaAkun.value || form.buat_akun);
const tampilSandi = ref(false);

// Kata sandi acak 10 karakter tanpa huruf yang mirip (0/O, 1/l/I) agar mudah disampaikan.
const buatSandi = () => {
    const abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    const acak = new Uint32Array(10);
    crypto.getRandomValues(acak);
    form.password = Array.from(acak, (n) => abjad[n % abjad.length]).join('');
    tampilSandi.value = true;
};

const simpan = () => {
    // Bagian akun hanya dikirim bila dipakai.
    form.transform((d) => ({
        ...d,
        buat_akun: punyaAkun.value ? undefined : d.buat_akun,
        email: tampilAkun.value ? d.email : undefined,
        password: tampilAkun.value ? d.password : undefined,
    }));

    if (ubah.value) {
        form.put(`/admin/guru/${g.id}`);
    } else {
        form.post('/admin/guru');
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
            <h2 class="mb-4 text-lg font-bold text-slate-900">Data guru</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <FormField label="Nama lengkap" untuk="nama" :error="form.errors.nama" wajib>
                    <input id="nama" v-model="form.nama" type="text" maxlength="100" :class="kelasInput" autofocus />
                </FormField>
                <FormField label="Nomor HP" untuk="no_hp" :error="form.errors.no_hp" hint="Contoh: 081234567890.">
                    <input id="no_hp" v-model="form.no_hp" type="tel" inputmode="tel" maxlength="20" :class="kelasInput" />
                </FormField>
                <div class="md:col-span-2">
                    <FormField label="Alamat" untuk="alamat" :error="form.errors.alamat">
                        <textarea id="alamat" v-model="form.alamat" rows="2" maxlength="500" :class="[kelasInput, '!h-auto py-2']" />
                    </FormField>
                </div>
                <FormField
                    label="Status"
                    untuk="status"
                    :error="form.errors.status"
                    hint="Status Nonaktif juga membuat akun login guru tidak bisa dipakai masuk."
                    wajib
                >
                    <select id="status" v-model="form.status" :class="kelasInput">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </FormField>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="mb-3 text-lg font-bold text-slate-900">Akun login</h2>

            <label v-if="!punyaAkun" class="mb-4 flex min-h-11 items-center gap-3 text-base text-slate-900">
                <input v-model="form.buat_akun" type="checkbox" class="size-5 accent-[#6D28D9]" />
                Buatkan akun login untuk guru ini
            </label>

            <div v-if="tampilAkun" class="grid gap-4 md:grid-cols-2">
                <FormField label="Email" untuk="email" :error="form.errors.email" hint="Dipakai guru untuk masuk." wajib>
                    <input id="email" v-model="form.email" type="email" autocomplete="off" maxlength="100" :class="kelasInput" />
                </FormField>

                <FormField
                    :label="punyaAkun ? 'Kata sandi baru' : 'Kata sandi awal'"
                    untuk="password"
                    :error="form.errors.password"
                    :hint="punyaAkun ? 'Kosongkan jika tidak ingin mengganti kata sandi.' : 'Minimal 8 karakter.'"
                    :wajib="!punyaAkun"
                >
                    <div class="flex gap-2">
                        <div class="relative flex-1">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="tampilSandi ? 'text' : 'password'"
                                autocomplete="new-password"
                                maxlength="72"
                                :class="[kelasInput, 'pr-12']"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-600"
                                :aria-label="tampilSandi ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                @click="tampilSandi = !tampilSandi"
                            >
                                <EyeOff v-if="tampilSandi" class="size-5" aria-hidden="true" />
                                <Eye v-else class="size-5" aria-hidden="true" />
                            </button>
                        </div>
                        <button type="button" :class="kelasTombolTepi" class="shrink-0 !px-3" @click="buatSandi">
                            <KeyRound class="size-5" aria-hidden="true" /> Buat otomatis
                        </button>
                    </div>
                </FormField>

                <div class="flex items-start gap-2 rounded-lg bg-blue-50 p-3 text-base text-blue-900 ring-1 ring-blue-200 md:col-span-2">
                    <Info class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                    <p>Catat kata sandi lalu sampaikan kepada guru. Setelah disimpan, kata sandi tidak bisa dilihat lagi. Jika lupa, buat yang baru lewat form ini.</p>
                </div>
            </div>
            <p v-else class="text-base text-slate-700">Guru ini belum punya akun login. Centang kotak di atas bila guru perlu masuk ke aplikasi.</p>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <Link :href="ubah ? `/admin/guru/${g.id}` : '/admin/guru'" :class="kelasTombolTepi">Batal</Link>
            <button type="submit" :class="kelasTombolUtama" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan…' : ubah ? 'Simpan perubahan' : 'Simpan guru' }}
            </button>
        </div>
    </form>
</template>
