<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { CircleAlert } from 'lucide-vue-next';

const props = defineProps({ status: Number });

const pesan = computed(() => ({
    403: {
        judul: 'Anda tidak punya akses ke halaman ini',
        isi: 'Halaman ini khusus untuk peran lain. Kembali ke beranda Anda, atau masuk dengan akun yang sesuai.',
    },
    404: {
        judul: 'Halaman tidak ditemukan',
        isi: 'Alamat yang Anda buka tidak ada atau sudah dipindah. Periksa penulisannya, atau kembali ke beranda.',
    },
}[props.status] ?? {
    judul: 'Terjadi gangguan pada aplikasi',
    isi: 'Coba muat ulang halaman beberapa saat lagi. Jika masih terjadi, hubungi Admin.',
}));
</script>

<template>
    <Head :title="`Galat ${status}`" />

    <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200 sm:p-8">
            <CircleAlert class="mx-auto size-10 text-slate-600" aria-hidden="true" />
            <p class="mt-3 text-base font-semibold text-slate-600">Galat {{ status }}</p>
            <h1 class="mt-1 text-xl font-bold text-slate-900">{{ pesan.judul }}</h1>
            <p class="mt-2 text-base text-slate-600">{{ pesan.isi }}</p>
            <Link href="/" class="mt-6 flex h-12 w-full items-center justify-center rounded-lg bg-slate-900 text-base font-semibold text-white hover:bg-slate-700">
                Kembali ke beranda
            </Link>
        </div>
    </div>
</template>
