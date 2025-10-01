import { createApp, h } from 'vue';
import { createInertiaApp, Head } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import AppSidebar from './components/AppSidebar.vue';
import './bootstrap';
import '../css/app.css';

createInertiaApp({
    title: (title) => `${title} - POS System`,
    resolve: async (name) => {
        const page = (await resolvePageComponent(`./pages/${name}.vue`, import.meta.glob('./pages/**/*.vue'))) as { default: any };
        return page.default;
    },
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });
        app.use(plugin);
        app.use(ZiggyVue);
        app.component('AppSidebar', AppSidebar);
        app.component('Head', Head);
        app.mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
