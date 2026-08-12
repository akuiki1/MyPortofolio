<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ProjectForm from '@/Pages/Admin/Projects/Partials/ProjectForm.vue';
import { useTranslations } from '@/Composables/useTranslations';

const props = defineProps({
    project: { type: Object, required: true },
    options: { type: Object, default: () => ({ categories: [], tags: [] }) },
    public_url: { type: String, default: null },
});

const { t } = useTranslations();
</script>

<template>
    <AdminLayout :title="`${t('portfolio.admin.projects.edit')} — ${project.title}`">
        <!-- Keyed on the id so switching projects rebuilds the form state. -->
        <ProjectForm
            :key="project.id"
            :project="project"
            :options="options"
            :public-url="public_url"
        />
    </AdminLayout>
</template>
