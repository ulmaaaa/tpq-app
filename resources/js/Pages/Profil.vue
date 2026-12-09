<script setup>
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { LogOut } from 'lucide-vue-next';
import { labelPeran } from '../navigasi';

defineProps({ judul: String });

const page = usePage();
const user = computed(() => page.props.auth.user);
const keluar = () => router.post('/logout');
</script>

<template>
    <Head title="Profil" />

    <div class="rounded-2xl bg-white p-6 ring-1 ring-slate-200">
        <dl class="space-y-4">
            <div>
                <dt class="text-sm font-medium text-slate-600">Nama</dt>
                <dd class="text-base font-semibold text-slate-900">{{ user.nama }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-600">Email</dt>
                <dd class="text-base font-semibold text-slate-900">{{ user.email }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-600">Peran</dt>
                <dd class="text-base font-semibold text-slate-900">{{ labelPeran[user.role] }}</dd>
            </div>
        </dl>

        <button
            type="button"
            class="mt-8 flex h-12 w-full items-center justify-center gap-2 rounded-lg border border-slate-300 text-base font-semibold text-slate-800 hover:bg-slate-50"
            @click="keluar"
        >
            <LogOut class="size-5" aria-hidden="true" />
            Keluar
        </button>
    </div>
</template>
