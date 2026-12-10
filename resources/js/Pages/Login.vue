<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CircleAlert, Eye, EyeOff } from 'lucide-vue-next';

const form = useForm({ email: '', password: '', ingat: false });
const page = usePage();
// Pesan dari server, misalnya saat akun dinonaktifkan ketika masih masuk.
const pesanServer = computed(() => page.props.flash?.galat);
const tampilSandi = ref(false);

// Hitung mundur saat terlalu banyak percobaan masuk.
const sisa = ref(0);
let pewaktu = null;

const berhenti = () => {
    clearInterval(pewaktu);
    pewaktu = null;
};

const mulaiHitungMundur = (detik) => {
    berhenti();
    // Berpatokan pada jam, bukan jumlah ketukan, agar tetap akurat bila tab sempat tertahan.
    const selesaiPada = Date.now() + detik * 1000;
    const perbarui = () => {
        sisa.value = Math.max(0, Math.ceil((selesaiPada - Date.now()) / 1000));
        if (sisa.value === 0) {
            berhenti();
            form.clearErrors();
        }
    };
    perbarui();
    pewaktu = setInterval(perbarui, 250);
};

const terkunci = computed(() => sisa.value > 0);

const masuk = () => {
    if (terkunci.value) return;

    form.post('/login', {
        onError: (galat) => {
            if (galat.tunggu) mulaiHitungMundur(Number(galat.tunggu));
        },
        onFinish: () => form.reset('password'),
    });
};

onBeforeUnmount(berhenti);
</script>

<template>
    <Head title="Masuk" />

    <div class="flex min-h-screen items-center justify-center bg-aksen-lembut px-4 py-8">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
            <h1 class="text-2xl font-bold text-slate-900">Manajemen TPQ</h1>
            <p class="mt-1 text-base text-slate-600">Masuk dengan email dan kata sandi Anda.</p>

            <div v-if="terkunci" role="alert" class="mt-5 flex items-start gap-2 rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
                <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                <p>
                    Terlalu banyak percobaan masuk. Tombol Masuk aktif lagi dalam
                    <span class="font-bold tabular-nums" aria-hidden="true">{{ sisa }} detik</span><span class="sr-only">beberapa detik</span>.
                </p>
            </div>

            <div v-else-if="pesanServer && !form.errors.email && !form.errors.password" role="alert" class="mt-5 flex items-start gap-2 rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
                <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                <p>{{ pesanServer }}</p>
            </div>

            <div v-else-if="form.errors.email || form.errors.password" role="alert" class="mt-5 flex items-start gap-2 rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
                <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                <div class="space-y-1">
                    <p v-if="form.errors.email">{{ form.errors.email }}</p>
                    <p v-if="form.errors.password">{{ form.errors.password }}</p>
                </div>
            </div>

            <form class="mt-6 space-y-5" novalidate @submit.prevent="masuk">
                <div>
                    <label for="email" class="mb-1 block text-base font-medium text-slate-800">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="username"
                        autofocus
                        class="h-12 w-full rounded-lg border border-slate-300 px-3 text-base focus:border-aksen focus:outline-2 focus:outline-aksen"
                    />
                </div>

                <div>
                    <label for="password" class="mb-1 block text-base font-medium text-slate-800">Kata sandi</label>
                    <div class="relative">
                        <input
                            id="password"
                            v-model="form.password"
                            :type="tampilSandi ? 'text' : 'password'"
                            autocomplete="current-password"
                            class="h-12 w-full rounded-lg border border-slate-300 pl-3 pr-12 text-base focus:border-aksen focus:outline-2 focus:outline-aksen"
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
                </div>

                <label class="flex min-h-11 items-center gap-3 text-base text-slate-800">
                    <input v-model="form.ingat" type="checkbox" class="size-5 accent-[#6D28D9]" />
                    Ingat saya di perangkat ini
                </label>

                <button
                    type="submit"
                    class="h-12 w-full rounded-lg bg-aksen-gelap text-base font-semibold text-white hover:bg-aksen disabled:opacity-60"
                    :disabled="form.processing || terkunci"
                >
                    {{ terkunci ? `Coba lagi dalam ${sisa} detik` : form.processing ? 'Memproses…' : 'Masuk' }}
                </button>
            </form>
        </div>
    </div>
</template>
