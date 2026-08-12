<script setup>
import { Placeholder } from '@tiptap/extensions';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { onBeforeUnmount, watch } from 'vue';
import { useTranslations } from '@/Composables/useTranslations';

/**
 * Tiptap 3 editor for the project description.
 *
 * The HTML it produces is run through App\Support\HtmlSanitizer on save, so the
 * allow-list there and the extensions enabled here should be kept in step.
 */
const model = defineModel({ type: String, default: '' });

const props = defineProps({
    id: { type: String, default: 'description' },
    describedby: { type: String, default: null },
});

const { t } = useTranslations();

const editor = useEditor({
    content: model.value || '',
    extensions: [
        // Link ships inside StarterKit in Tiptap 3 — configuring it here instead of
        // registering @tiptap/extension-link avoids a duplicate-extension warning.
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            link: {
                openOnClick: false,
                autolink: true,
                protocols: ['http', 'https', 'mailto'],
                HTMLAttributes: { rel: 'noopener noreferrer', target: '_blank' },
            },
        }),
        Placeholder.configure({ placeholder: () => t('portfolio.editor.placeholder') }),
    ],
    editorProps: {
        attributes: {
            id: props.id,
            role: 'textbox',
            'aria-multiline': 'true',
            'aria-label': 'Rich text editor',
            ...(props.describedby ? { 'aria-describedby': props.describedby } : {}),
            class: 'prose prose-sm sm:prose max-w-none min-h-[18rem] px-4 py-3 focus:outline-none',
        },
    },
    onUpdate: ({ editor }) => {
        model.value = editor.isEmpty ? '' : editor.getHTML();
    },
});

// Keep the editor in sync when the form is reset or reloaded from the server.
watch(model, (value) => {
    if (!editor.value) {
        return;
    }

    if ((value || '') !== editor.value.getHTML()) {
        editor.value.commands.setContent(value || '', { emitUpdate: false });
    }
});

onBeforeUnmount(() => editor.value?.destroy());

const buttons = [
    { key: 'bold', label: 'editor.bold', icon: 'B', run: (e) => e.chain().focus().toggleBold().run(), active: (e) => e.isActive('bold'), class: 'font-bold' },
    { key: 'italic', label: 'editor.italic', icon: 'I', run: (e) => e.chain().focus().toggleItalic().run(), active: (e) => e.isActive('italic'), class: 'italic' },
    { key: 'strike', label: 'editor.strike', icon: 'S', run: (e) => e.chain().focus().toggleStrike().run(), active: (e) => e.isActive('strike'), class: 'line-through' },
    { key: 'h2', label: 'editor.h2', icon: 'H2', run: (e) => e.chain().focus().toggleHeading({ level: 2 }).run(), active: (e) => e.isActive('heading', { level: 2 }) },
    { key: 'h3', label: 'editor.h3', icon: 'H3', run: (e) => e.chain().focus().toggleHeading({ level: 3 }).run(), active: (e) => e.isActive('heading', { level: 3 }) },
    { key: 'bullet', label: 'editor.bullet_list', icon: '•—', run: (e) => e.chain().focus().toggleBulletList().run(), active: (e) => e.isActive('bulletList') },
    { key: 'ordered', label: 'editor.ordered_list', icon: '1—', run: (e) => e.chain().focus().toggleOrderedList().run(), active: (e) => e.isActive('orderedList') },
    { key: 'quote', label: 'editor.quote', icon: '❝', run: (e) => e.chain().focus().toggleBlockquote().run(), active: (e) => e.isActive('blockquote') },
    { key: 'code', label: 'editor.code_block', icon: '</>', run: (e) => e.chain().focus().toggleCodeBlock().run(), active: (e) => e.isActive('codeBlock') },
];

function toggleLink() {
    if (!editor.value) {
        return;
    }

    if (editor.value.isActive('link')) {
        editor.value.chain().focus().unsetLink().run();

        return;
    }

    const previous = editor.value.getAttributes('link').href ?? '';
    const url = window.prompt(t('portfolio.editor.link_prompt'), previous);

    if (url === null) {
        return;
    }

    if (url === '') {
        editor.value.chain().focus().unsetLink().run();

        return;
    }

    editor.value.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
}
</script>

<template>
    <div
        class="overflow-hidden rounded-md border border-gray-300 bg-white shadow-sm focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500"
    >
        <div
            v-if="editor"
            class="flex flex-wrap items-center gap-1 border-b border-gray-200 bg-gray-50 p-1.5"
            role="toolbar"
            aria-label="Formatting"
        >
            <button
                v-for="button in buttons"
                :key="button.key"
                type="button"
                class="min-w-[2rem] rounded px-2 py-1 text-xs text-gray-700 hover:bg-gray-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                :class="[button.class, button.active(editor) ? 'bg-gray-900 text-white hover:bg-gray-800' : '']"
                :aria-pressed="button.active(editor)"
                :title="$t(`portfolio.${button.label}`)"
                @click="button.run(editor)"
            >
                {{ button.icon }}
            </button>

            <span class="mx-1 h-4 w-px bg-gray-300" aria-hidden="true" />

            <button
                type="button"
                class="rounded px-2 py-1 text-xs text-gray-700 hover:bg-gray-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                :class="editor.isActive('link') ? 'bg-gray-900 text-white hover:bg-gray-800' : ''"
                :aria-pressed="editor.isActive('link')"
                :title="$t('portfolio.editor.link')"
                @click="toggleLink"
            >
                🔗
            </button>

            <span class="mx-1 h-4 w-px bg-gray-300" aria-hidden="true" />

            <button
                type="button"
                class="rounded px-2 py-1 text-xs text-gray-700 hover:bg-gray-200 disabled:opacity-40"
                :title="$t('portfolio.editor.undo')"
                :disabled="!editor.can().undo()"
                @click="editor.chain().focus().undo().run()"
            >
                ↺
            </button>
            <button
                type="button"
                class="rounded px-2 py-1 text-xs text-gray-700 hover:bg-gray-200 disabled:opacity-40"
                :title="$t('portfolio.editor.redo')"
                :disabled="!editor.can().redo()"
                @click="editor.chain().focus().redo().run()"
            >
                ↻
            </button>
        </div>

        <EditorContent :editor="editor" />
    </div>
</template>

<style>
/* Placeholder text for the empty document. */
.tiptap p.is-editor-empty:first-child::before {
    content: attr(data-placeholder);
    float: left;
    height: 0;
    pointer-events: none;
    color: #9ca3af;
}
</style>
