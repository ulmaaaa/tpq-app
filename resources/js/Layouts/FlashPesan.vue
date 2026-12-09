<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck } from 'lucide-vue-next';

const page = usePage();
const sukses = computed(() => page.props.flash?.sukses);
const galat = computed(() => page.props.flash?.galat);
</script>

<template>
    <div v-if="sukses" role="status" class="mb-4 flex items-start gap-2 rounded-lg bg-green-50 p-3 text-base text-green-900 ring-1 ring-green-200">
        <CircleCheck class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
        <p>{{ sukses }}</p>
    </div>
    <div v-if="galat" role="alert" class="mb-4 flex items-start gap-2 rounded-lg bg-red-50 p-3 text-base text-red-900 ring-1 ring-red-200">
        <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
        <p>{{ galat }}</p>
    </div>
</template>
