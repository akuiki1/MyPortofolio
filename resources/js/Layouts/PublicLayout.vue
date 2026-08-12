<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import SeoHead from '@/Components/SeoHead.vue';
import { useAnalytics } from '@/Composables/useAnalytics';
import { useTranslations } from '@/Composables/useTranslations';

/**
 * Shell for every public page. GuestLayout is left alone — Breeze uses it for the
 * centred auth card and reusing it here would break the login screens.
 */
defineProps({
    seo: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const { locale, locales } = useTranslations();
const { trackCvDownload, trackContactIntent } = useAnalytics();

const site = computed(() => page.props.site ?? {});
const user = computed(() => page.props.auth?.user ?? null);
const year = new Date().getFullYear();
</script>

<template>
    <SeoHead :seo="seo" />

    <div class="flex min-h-screen flex-col bg-white text-gray-900">
        <a
            href="#main"
            class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-gray-900 focus:px-4 focus:py-2 focus:text-white"
        >
            {{ $t('portfolio.nav.skip_to_content') }}
        </a>

        <header class="border-b border-gray-100">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
                <Link
                    :href="route('home')"
                    class="flex items-center gap-2 rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                >
                    <ApplicationLogo class="h-8 w-8 fill-current text-gray-800" />
                    <span class="text-sm font-semibold tracking-tight">{{ site.owner }}</span>
                </Link>

                <nav class="flex items-center gap-1 text-sm" aria-label="Main">
                    <Link
                        :href="route('home')"
                        class="rounded px-3 py-2 text-gray-600 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :aria-current="route().current('home') ? 'page' : undefined"
                    >
                        {{ $t('portfolio.nav.work') }}
                    </Link>

                    <Link
                        :href="route('contact.show')"
                        class="rounded px-3 py-2 text-gray-600 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :aria-current="route().current('contact.show') ? 'page' : undefined"
                        @click="trackContactIntent('header')"
                    >
                        {{ $t('portfolio.nav.contact') }}
                    </Link>

                    <a
                        v-if="site.cv_url"
                        :href="site.cv_url"
                        class="ml-1 hidden rounded-md bg-gray-900 px-3 py-2 font-medium text-white hover:bg-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 sm:inline-block"
                        download
                        @click="trackCvDownload('header')"
                    >
                        {{ $t('portfolio.home.download_cv') }}
                    </a>

                    <Link
                        v-if="user?.is_admin"
                        :href="route('admin.dashboard')"
                        class="ml-1 rounded px-3 py-2 text-gray-500 hover:text-gray-900"
                    >
                        {{ $t('portfolio.nav.admin') }}
                    </Link>
                </nav>
            </div>
        </header>

        <main id="main" class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-gray-100 bg-gray-50">
            <div
                class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-8 text-sm text-gray-500 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <p>© {{ year }} {{ site.owner }} — {{ site.headline }}</p>

                <nav :aria-label="$t('portfolio.nav.language')" class="flex items-center gap-2">
                    <Link
                        v-for="(label, code) in locales"
                        :key="code"
                        :href="route('locale.switch', code)"
                        preserve-scroll
                        class="rounded px-2 py-1 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :class="code === locale ? 'font-semibold text-gray-900 underline' : ''"
                        :aria-current="code === locale ? 'true' : undefined"
                        :lang="code"
                    >
                        {{ label }}
                    </Link>
                </nav>
            </div>
        </footer>
    </div>
</template>
