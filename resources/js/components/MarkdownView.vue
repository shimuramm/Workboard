<script setup lang="ts">
import { MdPreview } from 'md-editor-v3';
import 'md-editor-v3/lib/preview.css';
import { MARKDOWN_LANGUAGE, useDark } from '@/lib/markdown';

defineProps<{ id: string; text: string }>();

const dark = useDark();
</script>

<template>
    <MdPreview
        :id="id"
        class="c-markdown"
        :model-value="text"
        :language="MARKDOWN_LANGUAGE"
        :theme="dark ? 'dark' : 'light'"
        :code-foldable="false"
        no-mermaid
        no-katex
        no-echarts
    />
</template>
