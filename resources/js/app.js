import './bootstrap';
import '@fontsource-variable/inter';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from './Layouts/AppLayout.vue';

// Halaman yang tampil tanpa sidebar/navigasi bawah.
const tanpaLayout = ['Login', 'Galat'];

createInertiaApp({
    title: (judul) => (judul ? `${judul} · Manajemen TPQ` : 'Manajemen TPQ'),
    // Tiap halaman diunduh hanya saat dibuka, supaya muatan awal kecil.
    resolve: async (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue');
        const page = await pages[`./Pages/${name}.vue`]();
        page.default.layout ??= tanpaLayout.includes(name) ? undefined : AppLayout;
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: { color: '#7C3AED' },
});
