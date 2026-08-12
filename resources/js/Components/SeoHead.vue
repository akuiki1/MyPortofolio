<script setup>
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Renders every meta tag from the `seo` prop the controllers build with
 * App\Support\Seo. Pages pass it straight through:
 *
 *   <SeoHead :seo="seo" />
 */
const props = defineProps({
    seo: {
        type: Object,
        default: () => ({}),
    },
});

// Escaping `<` keeps a stray closing script tag inside the data from ending the
// JSON-LD block early.
const jsonLd = computed(() =>
    props.seo?.json_ld
        ? JSON.stringify(props.seo.json_ld).replaceAll('<', '\\u003C')
        : null,
);
</script>

<template>
    <Head :title="seo.title">
        <meta v-if="seo.description" name="description" :content="seo.description" />
        <link v-if="seo.canonical" rel="canonical" :href="seo.canonical" />
        <meta v-if="seo.noindex" name="robots" content="noindex, nofollow" />

        <meta property="og:type" :content="seo.type || 'website'" />
        <meta property="og:title" :content="seo.title" />
        <meta v-if="seo.description" property="og:description" :content="seo.description" />
        <meta v-if="seo.canonical" property="og:url" :content="seo.canonical" />
        <meta v-if="seo.og_image" property="og:image" :content="seo.og_image" />
        <meta v-if="seo.site_name" property="og:site_name" :content="seo.site_name" />
        <meta v-if="seo.locale" property="og:locale" :content="seo.locale" />
        <meta
            v-if="seo.published_time"
            property="article:published_time"
            :content="seo.published_time"
        />
        <meta
            v-if="seo.modified_time"
            property="article:modified_time"
            :content="seo.modified_time"
        />

        <meta name="twitter:card" :content="seo.og_image ? 'summary_large_image' : 'summary'" />
        <meta name="twitter:title" :content="seo.title" />
        <meta v-if="seo.description" name="twitter:description" :content="seo.description" />
        <meta v-if="seo.og_image" name="twitter:image" :content="seo.og_image" />

        <!-- schema.org CreativeWork / WebSite, built server-side. -->
        <component :is="'script'" v-if="jsonLd" type="application/ld+json">{{
            jsonLd
        }}</component>
    </Head>
</template>
