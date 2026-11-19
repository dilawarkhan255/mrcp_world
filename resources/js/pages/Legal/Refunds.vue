<script setup lang="ts">
import LegalDocument from '@/components/legal/LegalDocument.vue';
defineProps<{ appName: string; summary: string; sections: { title: string; body: string }[]; updated: string }>();
</script>
<template>
    <LegalDocument
        :app-name="appName"
        title="Refund policy"
        :description="`When you can get your money back for a ${appName} subscription, and how to ask.`"
        :summary="summary"
        :sections="sections"
        :updated="updated"
    />
</template>
