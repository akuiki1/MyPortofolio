<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PortfolioImage from '@/Components/PortfolioImage.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useTranslations } from '@/Composables/useTranslations';

const props = defineProps({
    stats: { type: Object, required: true },
    recent: { type: Array, default: () => [] },
});

const { t } = useTranslations();

function formatSize(bytes) {
    if (!bytes) {
        return '0 MB';
    }

    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

const cards = computed(() => [
    { key: 'projects', label: 'portfolio.admin.dashboard.projects', value: props.stats.projects },
    { key: 'published', label: 'portfolio.admin.dashboard.published', value: props.stats.published },
    { key: 'drafts', label: 'portfolio.admin.dashboard.drafts', value: props.stats.drafts },
    { key: 'featured', label: 'portfolio.admin.dashboard.featured', value: props.stats.featured },
    { key: 'categories', label: 'portfolio.admin.dashboard.categories', value: props.stats.categories },
    { key: 'tags', label: 'portfolio.admin.dashboard.tags', value: props.stats.tags },
    { key: 'media', label: 'portfolio.admin.dashboard.media_files', value: props.stats.media_files },
    {
        key: 'size',
        label: 'portfolio.admin.dashboard.media_size',
        value: formatSize(props.stats.media_size),
    },
]);
</script>

<template>
    <AdminLayout :title="t('portfolio.admin.dashboard.title')">
        <p class="text-sm text-gray-600">
            {{ t('portfolio.admin.dashboard.welcome', { name: $page.props.auth.user?.name ?? '' }) }}
        </p>

        <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div
                v-for="card in cards"
                :key="card.key"
                class="rounded-lg border border-gray-200 bg-white p-4"
            >
                <dt class="text-xs uppercase tracking-wide text-gray-500">
                    {{ t(card.label) }}
                </dt>
                <dd class="mt-1 text-2xl font-semibold text-gray-900">{{ card.value }}</dd>
            </div>
        </dl>

        <section class="mt-8">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                    {{ t('portfolio.admin.dashboard.recent') }}
                </h2>
                <Link
                    :href="route('admin.projects.index')"
                    class="text-sm text-indigo-600 hover:underline"
                >
                    {{ t('portfolio.admin.nav.projects') }}
                </Link>
            </div>

            <ul class="mt-3 divide-y divide-gray-100 rounded-lg border border-gray-200 bg-white">
                <li
                    v-for="project in recent"
                    :key="project.id"
                    class="flex items-center gap-3 p-3"
                >
                    <PortfolioImage
                        :image="project.cover"
                        conversion="thumb"
                        :alt="project.title"
                        ratio="4/3"
                        class="w-14 shrink-0 rounded"
                    />
                    <div class="min-w-0 flex-1">
                        <Link
                            :href="project.edit_url"
                            class="truncate font-medium text-gray-900 hover:underline"
                        >
                            {{ project.title }}
                        </Link>
                        <p class="text-xs text-gray-500">
                            {{ project.published_label ?? t('portfolio.admin.projects.status.draft') }}
                        </p>
                    </div>
                </li>

                <li v-if="!recent.length" class="p-6 text-center text-sm text-gray-500">
                    {{ t('portfolio.admin.projects.empty') }}
                </li>
            </ul>
        </section>
    </AdminLayout>
</template>
