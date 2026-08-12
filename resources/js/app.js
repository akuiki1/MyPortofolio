import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { translate } from './Composables/useTranslations';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        // Translations ride along as a shared Inertia prop; keep a local handle so
        // the global `$t()` stays available inside plain templates.
        let translations = props.initialPage.props.translations ?? {};

        router.on('navigate', (event) => {
            translations = event.detail.page.props.translations ?? translations;
        });

        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue);

        app.config.globalProperties.$t = (key, replacements = {}) =>
            translate(translations, key, replacements);

        return app.mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
