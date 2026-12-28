<script setup lang="ts">
import Icon from '@/components/Icon.vue';
import { host } from '@/lib/share';
import type { Kind } from '@/lib/share';

const {
    kind,
    snippet,
    large = false,
} = defineProps<{
    kind: Kind;
    coverUrl: string | null;
    fileName: string | null;
    snippet: string | null;
    command: string | null;
    url: string | null;
    large?: boolean;
}>();
</script>

<template>
    <span class="c-thumb" :class="[`is-${kind}`, { 'c-thumb--large': large }]">
        <img
            v-if="kind === 'work' && coverUrl"
            :src="coverUrl"
            alt=""
            class="c-thumb__cover"
        />
        <template v-else-if="kind === 'work'">
            <span class="c-thumb__window">
                <span class="c-thumb__window-bar"></span>
                <span class="c-thumb__window-line"></span>
                <span class="c-thumb__window-line"></span>
                <span class="c-thumb__window-line"></span>
            </span>
            <span v-if="fileName" class="c-thumb__name u-mono u-ellipsis">{{
                fileName
            }}</span>
        </template>
        <template v-else-if="kind === 'template'">
            <span class="c-thumb__sheet"></span>
            <span class="c-thumb__sheet"></span>
            <span class="c-thumb__sheet">
                <span class="c-thumb__window-line"></span>
                <span class="c-thumb__window-line"></span>
                <span class="c-thumb__window-line"></span>
            </span>
            <span v-if="fileName" class="c-thumb__name u-mono u-ellipsis">{{
                fileName
            }}</span>
        </template>
        <span
            v-else-if="kind === 'prompt' || kind === 'manual'"
            class="c-thumb__bubble"
            >{{ snippet }}</span
        >
        <template v-else-if="kind === 'other'">
            <span class="c-thumb__art"><Icon name="more" :size="40" /></span>
            <span
                v-if="fileName || url"
                class="c-thumb__name u-mono u-ellipsis"
                >{{ fileName || host(url) }}</span
            >
        </template>
        <span v-else-if="kind === 'claude_md'" class="c-thumb__paper u-mono">{{
            snippet
        }}</span>
        <span v-else-if="kind === 'skill'" class="c-thumb__art is-column">
            <span class="c-thumb__command u-mono">{{ command }}</span>
            <span class="c-thumb__file u-mono">SKILL.md</span>
        </span>
        <span v-else class="c-thumb__art"
            ><Icon name="link" :size="32" /><b class="u-ellipsis">{{
                host(url)
            }}</b></span
        >
    </span>
</template>
