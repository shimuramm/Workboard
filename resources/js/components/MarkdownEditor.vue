<script setup lang="ts">
import { MdEditor } from 'md-editor-v3';
import type { ToolbarNames } from 'md-editor-v3';
import 'md-editor-v3/lib/style.css';
import { MARKDOWN_LANGUAGE, useDark } from '@/lib/markdown';

const text = defineModel<string>({ required: true });

defineProps<{ placeholder?: string }>();

const TOOLBARS: ToolbarNames[] = [
    'title',
    'bold',
    'italic',
    'strikeThrough',
    '-',
    'unorderedList',
    'orderedList',
    'task',
    'quote',
    '-',
    'codeRow',
    'code',
    'link',
    'table',
    '-',
    'revoke',
    'next',
    '=',
    'preview',
    'previewOnly',
];

const dark = useDark();
</script>

<template>
    <MdEditor
        v-model="text"
        class="c-markdown c-markdown--editor"
        :language="MARKDOWN_LANGUAGE"
        :theme="dark ? 'dark' : 'light'"
        :toolbars="TOOLBARS"
        :footers="[]"
        :placeholder="placeholder"
        :code-foldable="false"
        no-mermaid
        no-katex
        no-echarts
        no-prettier
        no-upload-img
    />
</template>
