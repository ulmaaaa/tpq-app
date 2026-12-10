<script setup>
import { Link } from '@inertiajs/vue3';

// Dua tab pada halaman Data guru. Tab aktif ditandai tebal + garis bawah (bukan hanya warna).
defineProps({ aktif: String });

const tab = [
    { kunci: 'guru', label: 'Guru', href: '/admin/guru' },
    { kunci: 'kelas', label: 'Kelas', href: '/admin/guru/kelas' },
];
</script>

<template>
    <nav class="mb-4 flex gap-2 border-b border-slate-200" aria-label="Guru dan kelas">
        <Link
            v-for="t in tab"
            :key="t.kunci"
            :href="t.href"
            class="-mb-px inline-flex min-h-11 items-center border-b-4 px-5 text-base"
            :class="aktif === t.kunci ? 'border-aksen font-bold text-aksen-gelap' : 'border-transparent font-medium text-slate-700 hover:text-slate-900'"
            :aria-current="aktif === t.kunci ? 'page' : undefined"
        >
            {{ t.label }}
        </Link>
    </nav>
</template>
