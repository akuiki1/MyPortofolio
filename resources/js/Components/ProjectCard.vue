<script setup>
import { Link } from '@inertiajs/vue3';
import PortfolioImage from '@/Components/PortfolioImage.vue';
import { useAnalytics } from '@/Composables/useAnalytics';

const props = defineProps({
    project: {
        type: Object,
        required: true,
    },
    /** The first card on the page carries the LCP image. */
    eager: {
        type: Boolean,
        default: false,
    },
    location: {
        type: String,
        default: 'home',
    },
});

const { trackProjectOpen } = useAnalytics();
</script>

<template>
    <article
        class="group relative flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white transition hover:border-gray-300 hover:shadow-md"
    >
        <PortfolioImage
            :image="project.cover"
            :conversion="eager ? 'medium' : 'thumb'"
            :alt="project.cover?.alt || project.title"
            :eager="eager"
            ratio="16/10"
            img-class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]"
        />

        <div class="flex flex-1 flex-col gap-2 p-5">
            <div class="flex items-center gap-2 text-xs text-gray-500">
                <span
                    v-if="project.is_featured"
                    class="rounded bg-gray-900 px-2 py-0.5 font-semibold uppercase tracking-wide text-white"
                >
                    {{ $t('portfolio.home.featured') }}
                </span>
                <time v-if="project.published_at" :datetime="project.published_at">
                    {{ project.published_label }}
                </time>
            </div>

            <h3 class="text-lg font-semibold text-gray-900">
                <!-- Stretched link: the whole card is the hit area, but only one
                     focusable element ends up in the tab order. -->
                <Link
                    :href="project.url"
                    class="after:absolute after:inset-0 after:content-[''] focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    @click="trackProjectOpen(project.slug, location)"
                >
                    {{ project.title }}
                </Link>
            </h3>

            <p v-if="project.excerpt" class="line-clamp-3 text-sm text-gray-600">
                {{ project.excerpt }}
            </p>

            <ul
                v-if="project.tags?.length"
                class="mt-auto flex flex-wrap gap-1.5 pt-3"
                :aria-label="$t('portfolio.project.tags')"
            >
                <li
                    v-for="tag in project.tags.slice(0, 4)"
                    :key="tag.id"
                    class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600"
                >
                    {{ tag.name }}
                </li>
            </ul>
        </div>
    </article>
</template>
