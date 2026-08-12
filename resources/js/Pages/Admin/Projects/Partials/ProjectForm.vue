<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Checkbox from '@/Components/Checkbox.vue';
import CategorySelector from '@/Components/CategorySelector.vue';
import ImageUploader from '@/Components/ImageUploader.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import MediaEmbed from '@/Components/MediaEmbed.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import RichTextEditor from '@/Components/RichTextEditor.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TagSelector from '@/Components/TagSelector.vue';
import TextInput from '@/Components/TextInput.vue';
import { resolveEmbed } from '@/Composables/useEmbedPreview';

/**
 * Shared create/edit form. Everything goes through Inertia's useForm — no axios,
 * no JSON endpoint. File uploads force multipart, and updates are POSTed with
 * `_method: put` because PHP cannot parse a multipart body on a real PUT.
 */
const props = defineProps({
    project: { type: Object, default: null },
    options: { type: Object, default: () => ({ categories: [], tags: [] }) },
    publicUrl: { type: String, default: null },
});

const isEdit = computed(() => Boolean(props.project?.id));

const form = useForm({
    title: props.project?.title ?? '',
    slug: props.project?.slug ?? '',
    excerpt: props.project?.excerpt ?? '',
    description: props.project?.description ?? '',
    meta_title: props.project?.meta_title ?? '',
    meta_description: props.project?.meta_description ?? '',
    is_featured: props.project?.is_featured ?? false,
    published_at: props.project?.published_at ?? '',
    order: props.project?.order ?? 0,
    categories: [...(props.project?.categories ?? [])],
    tags: [...(props.project?.tags ?? [])],
    embeds: [...(props.project?.embeds ?? [])],
    cover: null,
    cover_alt: props.project?.cover?.alt ?? '',
    gallery: [],
    remove_cover: false,
    remove_gallery: [],
});

function addEmbed() {
    form.embeds = [...form.embeds, { url: '', title: '' }];
}

function removeEmbed(index) {
    form.embeds = form.embeds.filter((_, i) => i !== index);
}

// Same detection rules as App\Support\MediaEmbed, mirrored for the live preview.
const embedPreviews = computed(() => form.embeds.map((embed) => resolveEmbed(embed)));

function submit() {
    const options = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.cover = null;
            form.gallery = [];
            form.remove_cover = false;
            form.remove_gallery = [];
        },
    };

    if (isEdit.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            route('admin.projects.update', props.project.id),
            options,
        );

        return;
    }

    form.post(route('admin.projects.store'), options);
}
</script>

<template>
    <form class="grid grid-cols-1 gap-6 lg:grid-cols-3" @submit.prevent="submit">
        <!-- Main column -->
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                    {{ $t('portfolio.admin.form.sections.content') }}
                </h2>

                <div class="mt-4 space-y-4">
                    <div>
                        <InputLabel for="title" :value="$t('portfolio.admin.form.title')" />
                        <TextInput
                            id="title"
                            v-model="form.title"
                            type="text"
                            class="mt-1 block w-full"
                            required
                            autofocus
                            :aria-invalid="Boolean(form.errors.title)"
                            aria-describedby="title-error"
                        />
                        <InputError id="title-error" :message="form.errors.title" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="slug" :value="$t('portfolio.admin.form.slug')" />
                        <TextInput
                            id="slug"
                            v-model="form.slug"
                            type="text"
                            class="mt-1 block w-full"
                            aria-describedby="slug-help slug-error"
                        />
                        <p id="slug-help" class="mt-1 text-xs text-gray-500">
                            {{ $t('portfolio.admin.form.slug_help') }}
                        </p>
                        <InputError id="slug-error" :message="form.errors.slug" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="excerpt" :value="$t('portfolio.admin.form.excerpt')" />
                        <textarea
                            id="excerpt"
                            v-model="form.excerpt"
                            rows="3"
                            maxlength="500"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            aria-describedby="excerpt-help excerpt-error"
                        />
                        <p id="excerpt-help" class="mt-1 text-xs text-gray-500">
                            {{ $t('portfolio.admin.form.excerpt_help') }} ({{ form.excerpt?.length ?? 0 }}/500)
                        </p>
                        <InputError id="excerpt-error" :message="form.errors.excerpt" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel
                            for="description"
                            :value="$t('portfolio.admin.form.description')"
                        />
                        <RichTextEditor
                            id="description"
                            v-model="form.description"
                            class="mt-1"
                            describedby="description-error"
                        />
                        <InputError
                            id="description-error"
                            :message="form.errors.description"
                            class="mt-1"
                        />
                    </div>
                </div>
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                    {{ $t('portfolio.admin.form.sections.media') }}
                </h2>

                <div class="mt-4 space-y-5">
                    <ImageUploader
                        id="cover"
                        v-model="form.cover"
                        :label="$t('portfolio.admin.form.cover')"
                        :help="$t('portfolio.admin.form.cover_help')"
                        :existing="form.remove_cover ? null : project?.cover"
                        :error="form.errors.cover"
                        :progress="form.progress?.percentage ?? null"
                        @update:removed="form.remove_cover = true"
                    />

                    <div>
                        <InputLabel for="cover_alt" :value="$t('portfolio.admin.form.cover_alt')" />
                        <TextInput
                            id="cover_alt"
                            v-model="form.cover_alt"
                            type="text"
                            class="mt-1 block w-full"
                            maxlength="160"
                        />
                        <InputError :message="form.errors.cover_alt" class="mt-1" />
                    </div>

                    <ImageUploader
                        id="gallery"
                        v-model="form.gallery"
                        multiple
                        :max="12"
                        :label="$t('portfolio.admin.form.gallery')"
                        :help="$t('portfolio.admin.form.gallery_help')"
                        :existing="project?.gallery ?? []"
                        :removed="form.remove_gallery"
                        :error="form.errors.gallery"
                        @update:removed="form.remove_gallery = $event"
                    />
                </div>
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                        {{ $t('portfolio.admin.form.sections.embeds') }}
                    </h2>
                    <SecondaryButton type="button" @click="addEmbed">
                        {{ $t('portfolio.admin.form.add_embed') }}
                    </SecondaryButton>
                </div>

                <p class="mt-2 text-xs text-gray-500">
                    {{ $t('portfolio.admin.form.embed_help') }}
                </p>

                <ul class="mt-4 space-y-4">
                    <li
                        v-for="(embed, index) in form.embeds"
                        :key="`embed-${index}`"
                        class="grid gap-4 rounded-md border border-gray-100 p-3 md:grid-cols-2"
                    >
                        <div class="space-y-3">
                            <div>
                                <InputLabel
                                    :for="`embed-url-${index}`"
                                    :value="$t('portfolio.admin.form.embed_url')"
                                />
                                <TextInput
                                    :id="`embed-url-${index}`"
                                    v-model="embed.url"
                                    type="url"
                                    class="mt-1 block w-full"
                                    placeholder="https://youtu.be/…"
                                />
                                <InputError
                                    :message="form.errors[`embeds.${index}.url`]"
                                    class="mt-1"
                                />
                            </div>

                            <div>
                                <InputLabel
                                    :for="`embed-title-${index}`"
                                    :value="$t('portfolio.admin.form.embed_title')"
                                />
                                <TextInput
                                    :id="`embed-title-${index}`"
                                    v-model="embed.title"
                                    type="text"
                                    class="mt-1 block w-full"
                                />
                            </div>

                            <button
                                type="button"
                                class="text-sm text-red-600 hover:underline"
                                @click="removeEmbed(index)"
                            >
                                {{ $t('portfolio.admin.form.remove_embed') }}
                            </button>
                        </div>

                        <!-- Live preview, resolved with the same rules as the server. -->
                        <div>
                            <MediaEmbed
                                v-if="embedPreviews[index]"
                                :embed="embedPreviews[index]"
                            />
                            <div
                                v-else
                                class="flex h-full min-h-[8rem] items-center justify-center rounded-md border border-dashed border-gray-200 text-xs text-gray-400"
                            >
                                {{ $t('portfolio.admin.form.preview') }}
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                    {{ $t('portfolio.admin.form.sections.publishing') }}
                </h2>

                <div class="mt-4 space-y-4">
                    <div>
                        <InputLabel
                            for="published_at"
                            :value="$t('portfolio.admin.form.published_at')"
                        />
                        <input
                            id="published_at"
                            v-model="form.published_at"
                            type="datetime-local"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            aria-describedby="published-help"
                        />
                        <p id="published-help" class="mt-1 text-xs text-gray-500">
                            {{ $t('portfolio.admin.form.published_at_help') }}
                        </p>
                        <InputError :message="form.errors.published_at" class="mt-1" />
                    </div>

                    <label class="flex items-center gap-2">
                        <Checkbox v-model:checked="form.is_featured" name="is_featured" />
                        <span class="text-sm text-gray-700">
                            {{ $t('portfolio.admin.form.is_featured') }}
                        </span>
                    </label>

                    <div>
                        <InputLabel for="order" :value="$t('portfolio.admin.form.order')" />
                        <TextInput
                            id="order"
                            v-model="form.order"
                            type="number"
                            min="0"
                            class="mt-1 block w-full"
                        />
                        <InputError :message="form.errors.order" class="mt-1" />
                    </div>
                </div>
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                    {{ $t('portfolio.admin.form.sections.taxonomy') }}
                </h2>

                <div class="mt-4 space-y-4">
                    <CategorySelector
                        v-model="form.categories"
                        :options="options.categories"
                        :error="form.errors.categories"
                    />
                    <TagSelector
                        v-model="form.tags"
                        :options="options.tags"
                        :error="form.errors.tags"
                    />
                </div>
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                    {{ $t('portfolio.admin.form.sections.seo') }}
                </h2>

                <div class="mt-4 space-y-4">
                    <div>
                        <InputLabel for="meta_title" :value="$t('portfolio.admin.form.meta_title')" />
                        <TextInput
                            id="meta_title"
                            v-model="form.meta_title"
                            type="text"
                            class="mt-1 block w-full"
                            maxlength="255"
                        />
                        <InputError :message="form.errors.meta_title" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel
                            for="meta_description"
                            :value="$t('portfolio.admin.form.meta_description')"
                        />
                        <textarea
                            id="meta_description"
                            v-model="form.meta_description"
                            rows="3"
                            maxlength="300"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <InputError :message="form.errors.meta_description" class="mt-1" />
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-3">
                <PrimaryButton :disabled="form.processing">
                    {{
                        form.processing
                            ? $t('portfolio.admin.form.saving')
                            : $t('portfolio.admin.form.save')
                    }}
                </PrimaryButton>

                <a
                    v-if="publicUrl"
                    :href="publicUrl"
                    target="_blank"
                    rel="noopener"
                    class="text-sm text-gray-600 underline hover:text-gray-900"
                >
                    {{ $t('portfolio.admin.form.preview') }}
                </a>

                <Link
                    :href="route('admin.projects.index')"
                    class="text-sm text-gray-500 hover:text-gray-900"
                >
                    {{ $t('portfolio.admin.form.back') }}
                </Link>

                <Transition
                    enter-from-class="opacity-0"
                    leave-to-class="opacity-0"
                    class="transition ease-in-out"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm text-green-600">
                        {{ $t('portfolio.admin.form.saved') }}
                    </p>
                </Transition>
            </div>
        </div>
    </form>
</template>
