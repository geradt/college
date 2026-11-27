import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from './Layouts/AppLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'FloridaCareerPaths.com';

createInertiaApp({
    // pages get "Page · Site"; a page whose title already leads with the
    // site name (the homepage) is used as-is
    title: (title) => (!title ? appName : title.startsWith(appName) ? title : `${title} · ${appName}`),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        const page = pages[`./Pages/${name}.vue`];
        // one persistent layout, so the search box and compare tray survive navigation
        page.default.layout = page.default.layout || AppLayout;
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: { color: '#0f7d80' },
});
