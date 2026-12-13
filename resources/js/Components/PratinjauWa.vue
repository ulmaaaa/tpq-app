<script setup>
import { computed } from 'vue';
import { potongTebal } from '../broadcast';

// Gelembung pesan bergaya WhatsApp. Teks apa adanya (tanpa v-html), *tebal* diubah menjadi huruf tebal.
const props = defineProps({ pesan: { type: String, required: true } });

const potongan = computed(() => potongTebal(props.pesan));
</script>

<template>
    <div class="rounded-2xl bg-[#E7E5DF] p-4" aria-label="Pratinjau pesan WhatsApp" role="group">
        <div class="max-w-full rounded-lg rounded-tl-none bg-[#D9FDD3] px-3 py-2 text-base leading-relaxed text-slate-900 shadow-sm">
            <p class="break-words whitespace-pre-wrap"><template v-for="(p, i) in potongan" :key="i"><strong v-if="p.tebal">{{ p.teks }}</strong><template v-else>{{ p.teks }}</template></template></p>
        </div>
    </div>
</template>
