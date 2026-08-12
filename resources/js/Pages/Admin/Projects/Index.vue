<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import DangerButton from '@/Components/DangerButton.vue';
import Modal from '@/Components/Modal.vue';
import PortfolioImage from '@/Components/PortfolioImage.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useTranslations } from '@/Composables/useTranslations';

const props = defineProps({
    projects: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTranslations();

const search = ref(props.filters.search ?? '');
const deleting = ref(null);
let debounce = null;

watch(search, (value) => {
    clearTimeout(debounce);
    debounce = setTimeout(() => {
        router.get(
            route('admin.projects.index'),
            value ? { search: value } : {},
            { preserveState: true, replace: true, only: ['projects', 'filters'] },
        );
    }, 300);
});

function move(project, direction) {
    router.post(
        route('admin.projects.move', project.id),
        { direction },
        { preserveScroll: true, only: ['projects', 'flash'] },
    );
}

function confirmDelete(project) {
    deleting.value = project;
}

function destroy() {
    router.delete(route('admin.projects.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => (deleting.value = null),
    });
}

function statusLabel(project) {
    if (project.is_published) {
        return t('portfolio.admin.projects.status.published');
    }

    return project.published_at
        ? t('portfolio.admin.projects.status.scheduled')
        : t('portfolio.admin.projects.status.draft');
}

function statusClass(project) {
    if (project.is_published) {
        return 'bg-green-100 text-green-800';
    }

    return project.published_at ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-700';
}
</script>

<template>
    <AdminLayout :title="t('portfolio.admin.projects.title')">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="sm:w-80">
                <label for="admin-search" class="sr-only">
                    {{ t('portfolio.admin.projects.search') }}
                </label>
                <input
                    id="admin-search"
                    v-model="search"
                    type="search"
                    :placeholder="t('portfolio.admin.projects.search')"
                    class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>

            <Link
                :href="route('admin.projects.create')"
                class="inline-flex items-center justify-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
            >
                {{ t('portfolio.admin.projects.create') }}
            </Link>
        </div>

        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">
                    {{ t('portfolio.admin.projects.title') }}
                </caption>
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">
                            {{ t('portfolio.admin.projects.columns.project') }}
                        </th>
                        <th scope="col" class="px-4 py-3">
                            {{ t('portfolio.admin.projects.columns.status') }}
                        </th>
                        <th scope="col" class="hidden px-4 py-3 lg:table-cell">
                            {{ t('portfolio.admin.projects.columns.taxonomy') }}
                        </th>
                        <th scope="col" class="px-4 py-3">
                            {{ t('portfolio.admin.projects.columns.order') }}
                        </th>
                        <th scope="col" class="px-4 py-3 text-right">
                            {{ t('portfolio.admin.projects.columns.actions') }}
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    <tr v-for="project in projects.data" :key="project.id" class="align-top">
                        <td class="px-4 py-3">
                            <div class="flex items-start gap-3">
                                <PortfolioImage
                                    :image="project.cover"
                                    conversion="thumb"
                                    :alt="project.title"
                                    ratio="4/3"
                                    class="w-16 shrink-0 rounded"
                                />
                                <div class="min-w-0">
                                    <Link
                                        :href="project.edit_url"
                                        class="font-medium text-gray-900 hover:underline"
                                    >
                                        {{ project.title }}
                                    </Link>
                                    <p class="truncate text-xs text-gray-500">/{{ project.slug }}</p>
                                    <p
                                        v-if="project.is_featured"
                                        class="mt-1 inline-block rounded bg-gray-900 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-white"
                                    >
                                        {{ $t('portfolio.home.featured') }}
                                    </p>
                                </div>
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            <span
                                class="inline-block rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="statusClass(project)"
                            >
                                {{ statusLabel(project) }}
                            </span>
                            <p v-if="project.published_label" class="mt-1 text-xs text-gray-500">
                                {{ project.published_label }}
                            </p>
                        </td>

                        <td class="hidden px-4 py-3 lg:table-cell">
                            <p class="text-xs text-gray-700">
                                {{ project.categories.join(', ') || '—' }}
                            </p>
                            <p class="mt-1 text-xs text-gray-400">
                                {{ project.tags.join(', ') }}
                            </p>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center gap-1">
                                <span class="w-6 text-xs text-gray-500">{{ project.order }}</span>
                                <button
                                    type="button"
                                    class="rounded border border-gray-200 px-1.5 py-0.5 text-xs hover:bg-gray-50"
                                    :aria-label="`${t('portfolio.admin.projects.move_up')}: ${project.title}`"
                                    @click="move(project, 'up')"
                                >
                                    ↑
                                </button>
                                <button
                                    type="button"
                                    class="rounded border border-gray-200 px-1.5 py-0.5 text-xs hover:bg-gray-50"
                                    :aria-label="`${t('portfolio.admin.projects.move_down')}: ${project.title}`"
                                    @click="move(project, 'down')"
                                >
                                    ↓
                                </button>
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3 text-sm">
                                <a
                                    :href="project.public_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="text-gray-500 hover:text-gray-900"
                                >
                                    {{ t('portfolio.admin.projects.view') }}
                                </a>
                                <Link
                                    :href="project.edit_url"
                                    class="text-indigo-600 hover:underline"
                                >
                                    {{ t('portfolio.admin.projects.edit') }}
                                </Link>
                                <button
                                    type="button"
                                    class="text-red-600 hover:underline"
                                    @click="confirmDelete(project)"
                                >
                                    {{ t('portfolio.admin.projects.delete') }}
                                </button>
                            </div>
                        </td>
                    </tr>

                    <tr v-if="!projects.data.length">
                        <td colspan="5" class="px-4 py-12 text-center text-gray-500">
                            {{ t('portfolio.admin.projects.empty') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav
            v-if="projects.links?.length > 3"
            class="mt-4 flex flex-wrap gap-1"
            aria-label="Pagination"
        >
            <Link
                v-for="link in projects.links"
                :key="link.label"
                :href="link.url ?? '#'"
                class="rounded border px-3 py-1.5 text-sm"
                :class="[
                    link.active ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                    !link.url ? 'pointer-events-none opacity-40' : '',
                ]"
                :aria-current="link.active ? 'page' : undefined"
                v-html="link.label"
            />
        </nav>

        <Modal :show="Boolean(deleting)" max-width="md" @close="deleting = null">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    {{ t('portfolio.admin.projects.delete_confirm_title', { title: deleting?.title ?? '' }) }}
                </h2>
                <p class="mt-2 text-sm text-gray-600">
                    {{ t('portfolio.admin.projects.delete_confirm_body') }}
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="deleting = null">
                        {{ t('portfolio.admin.projects.cancel') }}
                    </SecondaryButton>
                    <DangerButton @click="destroy">
                        {{ t('portfolio.admin.projects.delete_confirm_action') }}
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </AdminLayout>
</template>
