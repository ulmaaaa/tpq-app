<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AdminShell from './AdminShell.vue';
import MobileShell from './MobileShell.vue';

const page = usePage();
const peran = computed(() => page.props.auth.user?.role);
</script>

<template>
    <AdminShell v-if="peran === 'admin'">
        <slot />
    </AdminShell>
    <MobileShell v-else>
        <slot />
    </MobileShell>
</template>
