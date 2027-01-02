<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, X } from 'lucide-vue-next';

const page = usePage();
const tutup = ref(false);
// Pesan baru selalu tampil lagi, walaupun pesan sebelumnya sudah ditutup.
watch(() => page.props.flash, () => (tutup.value = false));

const pesan = computed(() => {
    const { sukses, galat } = page.props.flash ?? {};

    if (galat) {
        return { judul: 'Tidak dapat diproses', isi: galat, ikon: CircleAlert, peran: 'alert', warna: 'border-l-red-700', teks: 'text-red-800' };
    }

    return sukses ? { judul: 'Berhasil', isi: sukses, ikon: CircleCheck, peran: 'status', warna: 'border-l-green-700', teks: 'text-green-800' } : null;
});
</script>

<template>
    <div v-if="pesan && !tutup" :role="pesan.peran" class="mb-4 flex items-start gap-3 rounded-xl border border-l-4 border-slate-200 bg-white p-3 shadow-sm print:hidden" :class="pesan.warna">
        <component :is="pesan.ikon" class="mt-0.5 size-6 shrink-0" :class="pesan.teks" aria-hidden="true" />
        <div class="flex-1 text-base">
            <p class="font-bold" :class="pesan.teks">{{ pesan.judul }}</p>
            <p class="text-slate-800">{{ pesan.isi }}</p>
        </div>
        <button type="button" class="flex size-11 shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Tutup pesan" @click="tutup = true">
            <X class="size-5" aria-hidden="true" />
        </button>
    </div>
</template>
