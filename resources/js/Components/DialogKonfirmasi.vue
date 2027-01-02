<script setup>
import { nextTick, ref, watch } from 'vue';
import { TriangleAlert } from 'lucide-vue-next';
import { dialog, jawab } from '../konfirmasi';

const kotak = ref(null);

watch(
    () => dialog.buka,
    async (buka) => {
        await nextTick();
        if (buka && !kotak.value.open) kotak.value.showModal();
        if (!buka && kotak.value.open) kotak.value.close();
    },
);
</script>

<template>
    <!-- <dialog> bawaan HTML: fokus terkunci di dalam kotak dan tombol Esc berarti batal. -->
    <dialog ref="kotak" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-5 shadow-xl backdrop:bg-black/50" aria-labelledby="judul-konfirmasi" aria-describedby="isi-konfirmasi" @cancel.prevent="jawab(false)">
        <div class="flex items-start gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-700"><TriangleAlert class="size-6" aria-hidden="true" /></span>
            <div>
                <h2 id="judul-konfirmasi" class="text-lg font-bold text-slate-900">{{ dialog.judul }}</h2>
                <p id="isi-konfirmasi" class="mt-1 text-base text-slate-700">{{ dialog.pesan }}</p>
            </div>
        </div>
        <div class="mt-5 flex justify-end gap-3">
            <button type="button" autofocus class="h-11 rounded-xl border border-slate-300 px-4 text-base font-semibold text-slate-800" @click="jawab(false)">{{ dialog.tidak }}</button>
            <button type="button" class="h-11 rounded-xl bg-red-700 px-4 text-base font-semibold text-white" @click="jawab(true)">{{ dialog.ya }}</button>
        </div>
    </dialog>
</template>
