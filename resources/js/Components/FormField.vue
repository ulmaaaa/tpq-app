<script setup>
import { CircleAlert } from 'lucide-vue-next';

// Label + isian (slot) + petunjuk + pesan galat (ikon + teks, tidak hanya warna).
defineProps({
    label: String,
    untuk: String,
    error: String,
    hint: String,
    wajib: Boolean,
});
</script>

<template>
    <div>
        <label :for="untuk" class="mb-1 block text-base font-medium text-slate-800">
            {{ label }}<span v-if="wajib" class="text-red-800" aria-hidden="true"> *</span>
        </label>
        <slot />
        <p v-if="hint && !error" class="mt-1 text-base text-slate-600">{{ hint }}</p>
        <p v-if="error" class="mt-1 flex items-start gap-1.5 text-base text-red-800" role="alert">
            <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            {{ error }}
        </p>
    </div>
</template>
