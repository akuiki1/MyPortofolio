<script setup>
import { Link } from '@inertiajs/vue3';
import MediaEmbed from '@/Components/MediaEmbed.vue';
import PortfolioImage from '@/Components/PortfolioImage.vue';
import ProjectCard from '@/Components/ProjectCard.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

/**
 * Project detail page. `seo.json_ld` carries the schema.org CreativeWork block,
 * which <SeoHead> renders inside Inertia's <Head>.
 */
defineProps({
    project: { type: Object, required: true },
    related: { type: Array, default: () => [] },
    is_preview: { type: Boolean, default: false },
    seo: { type: Object, default: () => ({}) },
});
</script>

<template>
    <PublicLayout :seo="seo">
        <article class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
            <p
                v-if="is_preview"
                class="mb-6 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200"
                role="status"
            >
                {{ $t('portfolio.project.preview_notice') }}
            </p>

            <Link
                :href="route('home')"
                class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
            >
                ← {{ $t('portfolio.project.back') }}
            </Link>

            <header class="mt-6">
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
                    {{ project.title }}
                </h1>

                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-gray-500">
                    <time v-if="project.published_at" :datetime="project.published_at">
                        {{ $t('portfolio.project.published_on', { date: project.published_label }) }}
                    </time>

                    <ul v-if="project.categories?.length" class="flex flex-wrap gap-2">
                        <li
                            v-for="category in project.categories"
                            :key="category.id"
                            class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-700"
                        >
                            {{ category.name }}
                        </li>
                    </ul>
                </div>

                <p v-if="project.excerpt" class="mt-5 text-lg text-gray-600">
                    {{ project.excerpt }}
                </p>
            </header>

            <PortfolioImage
                v-if="project.cover"
                :image="project.cover"
                conversion="large"
                :alt="project.cover.alt || project.title"
                ratio="16/9"
                sizes="(min-width: 896px) 896px, 100vw"
                eager
                class="mt-8 rounded-xl"
            />

            <!-- Rich text: sanitised server-side by App\Support\HtmlSanitizer on save. -->
            <div
                v-if="project.description"
                class="prose prose-gray mt-10 max-w-none prose-headings:scroll-mt-24 prose-a:text-indigo-600"
                v-html="project.description"
            />

            <section v-if="project.embeds?.length" class="mt-12">
                <h2 class="text-xl font-semibold">{{ $t('portfolio.project.media') }}</h2>
                <div class="mt-4 grid gap-6">
                    <MediaEmbed
                        v-for="(embed, index) in project.embeds"
                        :key="`${embed.url}-${index}`"
                        :embed="embed"
                    />
                </div>
            </section>

            <section v-if="project.gallery?.length" class="mt-12">
                <h2 class="text-xl font-semibold">{{ $t('portfolio.project.gallery') }}</h2>
                <ul class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <li v-for="image in project.gallery" :key="image.id">
                        <a
                            :href="image.urls.original"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block overflow-hidden rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                            :aria-label="`${image.alt} — ${$t('portfolio.project.open_original')}`"
                        >
                            <PortfolioImage
                                :image="image"
                                conversion="medium"
                                :alt="image.alt"
                                ratio="4/3"
                                sizes="(min-width: 640px) 50vw, 100vw"
                            />
                        </a>
                    </li>
                </ul>
            </section>

            <footer v-if="project.tags?.length" class="mt-12 border-t border-gray-100 pt-6">
                <h2 class="text-sm font-medium text-gray-500">
                    {{ $t('portfolio.project.tags') }}
                </h2>
                <ul class="mt-2 flex flex-wrap gap-2">
                    <li
                        v-for="tag in project.tags"
                        :key="tag.id"
                        class="rounded-full bg-gray-100 px-3 py-1 text-sm text-gray-700"
                    >
                        {{ tag.name }}
                    </li>
                </ul>
            </footer>
        </article>

        <section v-if="related.length" class="border-t border-gray-100 bg-gray-50">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
                <h2 class="text-xl font-semibold">{{ $t('portfolio.project.related') }}</h2>
                <ul class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="item in related" :key="item.id">
                        <ProjectCard :project="item" location="related" />
                    </li>
                </ul>
            </div>
        </section>
    </PublicLayout>
</template>
