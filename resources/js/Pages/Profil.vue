<script setup>
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { LogOut } from 'lucide-vue-next';
import { labelPeran } from '../navigasi';

defineProps({ judul: String, detail: Object });

const inisial = (nama) => nama.replace(/^(Ustadzah|Ustadz)\s+/i, '').split(' ').slice(0, 2).map((k) => k[0]).join('');

const page = usePage();
const user = computed(() => page.props.auth.user);
const keluar = () => router.post('/logout');
</script>

<template>
    <Head title="Profil" />

    <div class="space-y-4">
        <section class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4">
            <span class="flex size-16 shrink-0 items-center justify-center rounded-full bg-aksen-lembut text-xl font-bold text-aksen-gelap" aria-hidden="true">{{ inisial(user.nama) }}</span>
            <div>
                <h2 class="text-lg font-bold text-slate-900">{{ user.nama }}</h2>
                <p class="mt-1 inline-block rounded-lg bg-aksen-lembut px-2 py-1 text-base font-semibold text-aksen-gelap">{{ labelPeran[user.role] }}</p>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4">
            <h3 class="text-lg font-bold text-slate-900">Data diri</h3>
            <dl class="mt-2 space-y-3 text-base">
                <div><dt class="text-slate-600">Email</dt><dd class="font-semibold">{{ user.email }}</dd></div>
                <div v-if="detail?.no_hp"><dt class="text-slate-600">No. WhatsApp</dt><dd class="font-semibold">{{ detail.no_hp }}</dd></div>
                <template v-if="detail?.kelas">
                    <div><dt class="text-slate-600">Kelas yang diampu</dt><dd class="font-semibold">{{ detail.kelas }}</dd></div>
                    <div><dt class="text-slate-600">Jumlah murid</dt><dd class="font-semibold">{{ detail.jumlahMurid }}</dd></div>
                </template>
            </dl>
        </section>

        <button type="button" class="flex h-12 w-full items-center justify-center gap-2 rounded-xl border border-red-700 bg-white text-base font-semibold text-red-800" @click="keluar">
            <LogOut class="size-5" aria-hidden="true" /> Keluar
        </button>

        <section v-if="user.role !== 'admin'" class="rounded-2xl border border-slate-200 bg-white p-4 text-base">
            <h3 class="text-lg font-bold text-slate-900">Bantuan</h3>
            <p class="text-slate-600">Ada data yang salah atau lupa kata sandi? Hubungi admin TPQ.</p>
        </section>
    </div>
</template>
