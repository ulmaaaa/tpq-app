<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { labelPeran, menuGuru, menuKepala, sedangDi } from '../navigasi';
import FlashPesan from './FlashPesan.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const judul = computed(() => page.props.judul ?? 'Manajemen TPQ');
const url = computed(() => page.url);
const menu = computed(() => (user.value.role === 'kepala' ? menuKepala : menuGuru));
</script>

<template>
    <div :data-peran="user.role" class="min-h-screen bg-aksen-lembut">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white">
            <div class="mx-auto flex h-14 max-w-2xl items-center justify-between gap-3 px-4">
                <h1 class="truncate text-lg font-bold text-slate-900">{{ judul }}</h1>
                <p class="shrink-0 text-sm font-medium text-aksen-gelap">{{ labelPeran[user.role] }}</p>
            </div>
        </header>

        <main class="mx-auto max-w-2xl px-4 pb-28 pt-4">
            <FlashPesan />
            <slot />
        </main>

        <nav class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white" aria-label="Menu utama">
            <ul class="mx-auto grid max-w-2xl" :style="{ gridTemplateColumns: `repeat(${menu.length}, minmax(0, 1fr))` }">
                <li v-for="item in menu" :key="item.href">
                    <Link
                        :href="item.href"
                        class="flex min-h-16 flex-col items-center justify-center gap-1 border-t-4 px-1 text-center text-sm leading-tight"
                        :class="sedangDi(url, item.href)
                            ? 'border-aksen font-bold text-aksen-gelap'
                            : 'border-transparent font-medium text-slate-600'"
                        :aria-current="sedangDi(url, item.href) ? 'page' : undefined"
                    >
                        <component :is="item.ikon" class="size-6" aria-hidden="true" />
                        {{ item.label }}
                    </Link>
                </li>
            </ul>
        </nav>
    </div>
</template>
