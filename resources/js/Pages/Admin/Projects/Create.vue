<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ProjectForm from '@/Pages/Admin/Projects/Partials/ProjectForm.vue';
import { useTranslations } from '@/Composables/useTranslations';

defineProps({
    options: { type: Object, default: () => ({ categories: [], tags: [] }) },
});

const { t } = useTranslations();
</script>

<template>
    <AdminLayout :title="t('portfolio.admin.projects.create')">
        <ProjectForm :options="options" />
    </AdminLayout>
</template>
