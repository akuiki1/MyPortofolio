<script setup>
import { Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ProjectCard from '@/Components/ProjectCard.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useAnalytics } from '@/Composables/useAnalytics';

const props = defineProps({
    projects: { type: Array, default: () => [] },
    featured: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    seo: { type: Object, default: () => ({}) },
});

const { trackCvDownload, trackContactIntent } = useAnalytics();

const search = ref(props.filters.search ?? '');
let debounce = null;

// Filtering is a normal Inertia visit — the server answers from the cached payload,
// so there is no client-side state to keep in sync.
watch(search, (value) => {
    clearTimeout(debounce);
    debounce = setTimeout(() => {
        router.get(
            route('home'),
            { ...(props.filters.category ? { category: props.filters.category } : {}), ...(value ? { search: value } : {}) },
            { preserveState: true, preserveScroll: true, replace: true, only: ['projects', 'filters'] },
        );
    }, 300);
});

const hasFilters = computed(() => Boolean(props.filters.category || props.filters.search));

function categoryHref(slug) {
    return route('home', {
        ...(slug ? { category: slug } : {}),
        ...(props.filters.search ? { search: props.filters.search } : {}),
    });
}
</script>

<template>
    <PublicLayout :seo="seo">
        <!-- Hero -->
        <section class="mx-auto max-w-6xl px-4 pb-10 pt-16 sm:px-6 sm:pt-24">
            <p class="text-sm font-medium uppercase tracking-widest text-gray-400">
                {{ $t('portfolio.home.eyebrow') }}
            </p>
            <h1 class="mt-3 max-w-3xl text-4xl font-bold tracking-tight sm:text-5xl">
                {{ $t('portfolio.home.title') }}
            </h1>
            <p class="mt-4 max-w-2xl text-lg text-gray-600">
                {{ $t('portfolio.home.subtitle') }}
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
                <Link
                    :href="route('contact.show')"
                    class="rounded-md bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
                    @click="trackContactIntent('hero')"
                >
                    {{ $t('portfolio.home.contact_me') }}
                </Link>

                <a
                    v-if="$page.props.site?.cv_url"
                    :href="$page.props.site.cv_url"
                    download
                    class="rounded-md border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-800 hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
                    @click="trackCvDownload('hero')"
                >
                    {{ $t('portfolio.home.download_cv') }}
                </a>
            </div>
        </section>

        <!-- Filters -->
        <section class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex flex-col gap-4 border-y border-gray-100 py-4 sm:flex-row sm:items-center sm:justify-between">
                <nav class="flex flex-wrap gap-2" aria-label="Categories">
                    <Link
                        :href="categoryHref(null)"
                        preserve-scroll
                        class="rounded-full px-3 py-1.5 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :class="
                            !filters.category
                                ? 'bg-gray-900 text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                        "
                        :aria-current="!filters.category ? 'true' : undefined"
                    >
                        {{ $t('portfolio.home.filter_all') }}
                    </Link>

                    <Link
                        v-for="category in categories"
                        :key="category.id"
                        :href="categoryHref(category.slug)"
                        preserve-scroll
                        class="rounded-full px-3 py-1.5 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :class="
                            filters.category === category.slug
                                ? 'bg-gray-900 text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                        "
                        :aria-current="filters.category === category.slug ? 'true' : undefined"
                    >
                        {{ category.name }}
                        <span class="text-xs opacity-70">{{ category.projects_count }}</span>
                    </Link>
                </nav>

                <div class="sm:w-64">
                    <label :for="'project-search'" class="sr-only">
                        {{ $t('portfolio.home.search_label') }}
                    </label>
                    <input
                        id="project-search"
                        v-model="search"
                        type="search"
                        :placeholder="$t('portfolio.home.search_placeholder')"
                        class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                </div>
            </div>
        </section>

        <!-- Grid -->
        <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            <h2 class="sr-only">{{ $t('portfolio.home.all_projects') }}</h2>

            <ul
                v-if="projects.length"
                class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3"
            >
                <li v-for="(project, index) in projects" :key="project.id">
                    <ProjectCard :project="project" :eager="index === 0" location="home" />
                </li>
            </ul>

            <div v-else class="rounded-lg border border-dashed border-gray-300 py-16 text-center">
                <p class="text-gray-500">
                    {{ hasFilters ? $t('portfolio.home.empty_filtered') : $t('portfolio.home.empty') }}
                </p>
                <Link
                    v-if="hasFilters"
                    :href="route('home')"
                    class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline"
                >
                    {{ $t('portfolio.home.reset') }}
                </Link>
            </div>
        </section>
    </PublicLayout>
</template>
