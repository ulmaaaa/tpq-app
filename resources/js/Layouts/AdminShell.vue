<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronDown, LogOut, Menu, X } from 'lucide-vue-next';
import { labelPeran, menuAdmin, sedangDi } from '../navigasi';
import FlashPesan from './FlashPesan.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const judul = computed(() => page.props.judul ?? 'Manajemen TPQ');
const url = computed(() => page.url);

const drawerTerbuka = ref(false); // hanya dipakai di layar sempit
const submenuTerbuka = ref(true); // submenu Data master terbuka secara bawaan

const keluar = () => router.post('/logout');
</script>

<template>
    <div data-peran="admin" class="min-h-screen bg-slate-50">
        <!-- Latar gelap saat drawer terbuka di layar sempit -->
        <div v-if="drawerTerbuka" class="fixed inset-0 z-30 bg-black/40 lg:hidden" @click="drawerTerbuka = false" />

        <!-- Sidebar 260 px -->
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-[260px] flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0"
            :class="drawerTerbuka ? 'translate-x-0' : '-translate-x-full'"
            aria-label="Menu utama"
        >
            <div class="flex h-16 items-center justify-between border-b border-slate-200 px-5">
                <span class="text-lg font-bold text-aksen-gelap">Manajemen TPQ</span>
                <button type="button" class="flex size-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Tutup menu" @click="drawerTerbuka = false">
                    <X class="size-6" aria-hidden="true" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto p-3">
                <template v-for="item in menuAdmin" :key="item.label">
                    <!-- Item dengan submenu -->
                    <div v-if="item.anak">
                        <button
                            type="button"
                            class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-left text-base font-medium text-slate-700 hover:bg-slate-100"
                            :aria-expanded="submenuTerbuka"
                            @click="submenuTerbuka = !submenuTerbuka"
                        >
                            <component :is="item.ikon" class="size-5 shrink-0" aria-hidden="true" />
                            <span class="flex-1">{{ item.label }}</span>
                            <ChevronDown class="size-5 transition-transform" :class="submenuTerbuka ? 'rotate-180' : ''" aria-hidden="true" />
                        </button>
                        <div v-show="submenuTerbuka" class="mt-1 space-y-1 pl-5">
                            <Link
                                v-for="anak in item.anak"
                                :key="anak.href"
                                :href="anak.href"
                                class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-base hover:bg-slate-100"
                                :class="sedangDi(url, anak.href) ? 'bg-aksen-lembut font-semibold text-aksen-gelap' : 'text-slate-700'"
                                :aria-current="sedangDi(url, anak.href) ? 'page' : undefined"
                                @click="drawerTerbuka = false"
                            >
                                <component :is="anak.ikon" class="size-5 shrink-0" aria-hidden="true" />
                                {{ anak.label }}
                            </Link>
                        </div>
                    </div>

                    <!-- Item biasa -->
                    <Link
                        v-else
                        :href="item.href"
                        class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-base hover:bg-slate-100"
                        :class="sedangDi(url, item.href) ? 'bg-aksen-lembut font-semibold text-aksen-gelap' : 'font-medium text-slate-700'"
                        :aria-current="sedangDi(url, item.href) ? 'page' : undefined"
                        @click="drawerTerbuka = false"
                    >
                        <component :is="item.ikon" class="size-5 shrink-0" aria-hidden="true" />
                        {{ item.label }}
                    </Link>
                </template>
            </nav>

            <div class="border-t border-slate-200 p-3">
                <button type="button" class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-base font-medium text-slate-700 hover:bg-slate-100" @click="keluar">
                    <LogOut class="size-5 shrink-0" aria-hidden="true" />
                    Keluar
                </button>
            </div>
        </aside>

        <!-- Isi halaman -->
        <div class="lg:pl-[260px]">
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
                <button type="button" class="flex size-11 items-center justify-center rounded-lg text-slate-700 hover:bg-slate-100 lg:hidden" aria-label="Buka menu" @click="drawerTerbuka = true">
                    <Menu class="size-6" aria-hidden="true" />
                </button>
                <h1 class="flex-1 truncate text-xl font-bold text-slate-900">{{ judul }}</h1>
                <div class="text-right leading-tight">
                    <p class="text-base font-semibold text-slate-900">{{ user.nama }}</p>
                    <p class="text-sm text-slate-600">{{ labelPeran[user.role] }}</p>
                </div>
            </header>

            <main class="p-4 sm:p-6">
                <FlashPesan />
                <slot />
            </main>
        </div>
    </div>
</template>
