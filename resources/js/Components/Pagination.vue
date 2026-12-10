<script setup>
import { Link } from '@inertiajs/vue3';

// Menerima paginator Laravel (dikirim lewat Inertia).
defineProps({ data: Object });
</script>

<template>
    <nav v-if="data && data.total > 0" class="mt-4 flex flex-wrap items-center justify-between gap-3" aria-label="Halaman data">
        <p class="text-base text-slate-700">
            Menampilkan {{ data.from }}–{{ data.to }} dari {{ data.total }} data
        </p>
        <div v-if="data.last_page > 1" class="flex items-center gap-2">
            <Link
                v-if="data.prev_page_url"
                :href="data.prev_page_url"
                preserve-scroll
                class="inline-flex h-11 items-center rounded-lg border border-slate-300 bg-white px-4 text-base font-semibold text-slate-800 hover:bg-slate-50"
            >
                Sebelumnya
            </Link>
            <span class="px-2 text-base text-slate-700">Halaman {{ data.current_page }} dari {{ data.last_page }}</span>
            <Link
                v-if="data.next_page_url"
                :href="data.next_page_url"
                preserve-scroll
                class="inline-flex h-11 items-center rounded-lg border border-slate-300 bg-white px-4 text-base font-semibold text-slate-800 hover:bg-slate-50"
            >
                Berikutnya
            </Link>
        </div>
    </nav>
</template>
